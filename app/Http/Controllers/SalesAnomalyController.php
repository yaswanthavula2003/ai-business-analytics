<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SalesAnomalyController extends Controller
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
     * Get organization-scoped sales query.
     */
    private function getOrganizationSalesQuery($organization, $datasetId = null)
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
            );

        if ($datasetId !== null) {
            $query->where(
                'sales_records.dataset_id',
                $datasetId
            );
        }

        return $query;
    }

    /**
     * Detect sales anomalies.
     */
    public function detect(Request $request)
    {
        try {

            // Get current organization.
            $organization = $this->getOrganization($request);

            // Validate request.
            $validated = $request->validate([
                'dataset_id' => 'nullable|integer|min:1',
            ]);

            $datasetId = $validated['dataset_id'] ?? null;

            // Verify dataset ownership.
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

            // Organization-restricted sales query.
            $query = $this->getOrganizationSalesQuery(
                $organization,
                $datasetId
            );

            // Get sales records.
            $sales = $query
                ->select(
                    'sales_records.id',
                    'sales_records.product_name'
                )
                ->selectRaw("
                    COALESCE(sales_records.total_amount, 0) AS revenue
                ")
                ->orderBy('sales_records.id')
                ->get();

            // Minimum records required.
            if ($sales->count() < 5) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'At least 5 sales records are required for anomaly detection.'
                ], 422);
            }

            // Prepare ML input.
            $salesData = $sales->map(function ($sale) {

                return [
                    'id' => $sale->id,
                    'product_name' => $sale->product_name,
                    'revenue' => (float) $sale->revenue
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
                    $mlUrl . '/detect-anomalies',
                    [
                        'sales' => $salesData
                    ]
                );

            // Handle ML service errors.
            if (!$response->successful()) {

                Log::error('Anomaly detection ML error', [
                    'organization_id' => $organization->id,
                    'dataset_id' => $datasetId,
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Anomaly detection service failed. Please check the ML service.'
                ], 502);
            }

            $result = $response->json();

            if (
                !is_array($result) ||
                !isset($result['results']) ||
                !is_array($result['results'])
            ) {
                throw new RuntimeException(
                    'Invalid response received from anomaly detection service.'
                );
            }

            // Convert ML results into application results.
            $anomalies = collect($result['results'])
                ->map(function ($item) use ($sales) {

                    if (!is_array($item)) {
                        return null;
                    }

                    $index = filter_var(
                        $item['index'] ?? null,
                        FILTER_VALIDATE_INT
                    );

                    if (
                        $index === false ||
                        $index === null ||
                        $index < 0 ||
                        $index >= $sales->count()
                    ) {
                        return null;
                    }

                    $original = $sales->get($index);

                    if (!$original) {
                        return null;
                    }

                    $status = $item['status'] ?? 'Normal';

                    // Accept only known statuses.
                    if (!in_array($status, ['Anomaly', 'Normal'], true)) {
                        $status = 'Normal';
                    }

                    return [
                        'id' => $original->id,
                        'product_name' => $original->product_name ?? 'Unknown',
                        'revenue' => (float) (
                            $item['revenue'] ?? $original->revenue
                        ),
                        'status' => $status,
                        'message' => is_string($item['message'] ?? null)
                            ? $item['message']
                            : ''
                    ];
                })
                ->filter()
                ->values();

            // Separate anomalies and normal records.
            $anomalyResults = $anomalies
                ->where('status', 'Anomaly')
                ->values();

            $normalResults = $anomalies
                ->where('status', 'Normal')
                ->values();

            // Return results.
            return response()->json([
                'success' => true,
                'total_records' => $anomalies->count(),
                'anomaly_count' => $anomalyResults->count(),
                'normal_count' => $normalResults->count(),
                'results' => $anomalies,
                'anomalies' => $anomalyResults
            ]);

        } catch (Throwable $e) {

            Log::error('Anomaly detection error', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Anomaly detection failed.'
            ], 500);
        }
    }
}
