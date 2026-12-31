<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CustomerSegmentationController extends Controller
{
    /**
     * Get current organization.
     */
    private function getOrganization(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        if (!$organization) {
            abort(403, 'No organization selected.');
        }

        return $organization;
    }

    /**
     * Get organization-scoped customer sales query.
     */
    private function getOrganizationCustomerQuery($organization, $datasetId = null)
    {
        $query = DB::table('sales_records')
            ->join(
                'datasets',
                'sales_records.dataset_id',
                '=',
                'datasets.id'
            )
            ->where(
                'datasets.organization_id',
                $organization->id
            )
            ->whereNotNull('sales_records.customer_id')
            ->where('sales_records.customer_id', '!=', '');

        if ($datasetId !== null) {
            $query->where(
                'sales_records.dataset_id',
                $datasetId
            );
        }

        return $query;
    }

    /**
     * Generate customer segmentation.
     */
    public function generate(Request $request)
    {
        try {

            // Get current organization.
            $organization = $this->getOrganization($request);

            // Validate input.
            $validated = $request->validate([
                'dataset_id' => 'nullable|integer|min:1',
            ]);

            $datasetId = $validated['dataset_id'] ?? null;

            // Verify selected dataset belongs to current organization.
            if ($datasetId !== null) {

                $datasetExists = Dataset::where(
                    'organization_id',
                    $organization->id
                )
                    ->where('id', $datasetId)
                    ->exists();

                if (!$datasetExists) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Dataset not found in this organization.'
                    ], 404);
                }
            }

            // Organization-restricted customer query.
            $query = $this->getOrganizationCustomerQuery(
                $organization,
                $datasetId
            );

            // Group sales records by customer.
            $customers = $query
                ->select('sales_records.customer_id')
                ->selectRaw(
                    'MAX(sales_records.customer_name) AS customer_name'
                )
                ->selectRaw(
                    'COALESCE(SUM(sales_records.total_amount), 0) AS total_spent'
                )
                ->selectRaw(
                    'COUNT(*) AS total_orders'
                )
                ->selectRaw(
                    'COALESCE(SUM(sales_records.quantity), 0) AS total_quantity'
                )
                ->selectRaw(
                    'COALESCE(SUM(sales_records.profit), 0) AS total_profit'
                )
                ->groupBy('sales_records.customer_id')
                ->get();

            // Minimum unique customers required.
            if ($customers->count() < 3) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'At least 3 unique customers with customer IDs are required. Found: '
                        . $customers->count()
                ], 422);
            }

            // Prepare customer information for ML.
            $customerData = $customers->map(function ($customer) {

                return [
                    'customer_id' => $customer->customer_id,
                    'customer_name' => $customer->customer_name ?? 'Unknown',
                    'total_spent' => (float) $customer->total_spent,
                    'total_orders' => (int) $customer->total_orders,
                    'total_quantity' => (int) $customer->total_quantity,
                    'total_profit' => (float) $customer->total_profit
                ];

            })->values()->all();

            // Get ML service URL.
            $mlUrl = rtrim(
                config(
                    'services.ml.url',
                    env('ML_SERVICE_URL', 'http://127.0.0.1:8001')
                ),
                '/'
            );

            // Call Python ML service.
            $response = Http::connectTimeout(10)
                ->timeout(60)
                ->post(
                    $mlUrl . '/customer-segmentation',
                    [
                        'customers' => $customerData
                    ]
                );

            // Handle ML service errors.
            if (!$response->successful()) {

                Log::error('Customer segmentation ML error', [
                    'organization_id' => $organization->id,
                    'dataset_id' => $datasetId,
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Customer segmentation service failed. Please check the ML service.'
                ], 502);
            }

            $result = $response->json();

            // Validate ML response.
            if (
                !is_array($result) ||
                !isset($result['customers']) ||
                !is_array($result['customers'])
            ) {
                throw new RuntimeException(
                    'Invalid response received from customer segmentation service.'
                );
            }

            // Match ML results with authorized customer details.
            $customerDetails = collect($result['customers'])
                ->filter(function ($customer) {
                    return is_array($customer)
                        && isset($customer['customer_id']);
                })
                ->map(function ($customer) use ($customers) {

                    $original = $customers->firstWhere(
                        'customer_id',
                        $customer['customer_id']
                    );

                    if (!$original) {
                        return null;
                    }

                    // Preserve ML segmentation output,
                    // but use original database values.
                    return array_merge($customer, [
                        'customer_id' => $original->customer_id,
                        'customer_name' =>
                            $original->customer_name ?? 'Unknown',

                        'total_spent' =>
                            (float) $original->total_spent,

                        'total_profit' =>
                            (float) $original->total_profit,

                        'total_quantity' =>
                            (int) $original->total_quantity,

                        'total_orders' =>
                            (int) $original->total_orders,
                    ]);
                })
                ->filter()
                ->values();

            $segmentSummary = $result['segment_summary'] ?? [];

            if (!is_array($segmentSummary)) {
                $segmentSummary = [];
            }

            // Return segmentation results.
            return response()->json([
                'success' => true,
                'total_customers' => $customerDetails->count(),
                'customers' => $customerDetails,
                'segment_summary' => $segmentSummary
            ]);

        } catch (Throwable $e) {

            Log::error('Customer segmentation error', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Customer segmentation failed.'
            ], 500);
        }
    }
}
