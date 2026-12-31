<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class SalesForecastController extends Controller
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
     * Generate sales forecast.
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

            // Get monthly sales.
            $monthlySales = $query
                ->selectRaw("
                    TO_CHAR(
                        DATE_TRUNC('month', sales_records.sale_date),
                        'YYYY-MM'
                    ) AS month
                ")
                ->selectRaw(
                    'SUM(sales_records.total_amount) AS revenue'
                )
                ->whereNotNull('sales_records.sale_date')
                ->groupByRaw("
                    DATE_TRUNC('month', sales_records.sale_date)
                ")
                ->orderByRaw("
                    DATE_TRUNC('month', sales_records.sale_date)
                ")
                ->get();

            // Validate historical data.
            if ($monthlySales->count() < 3) {
                return response()->json([
                    'success' => false,
                    'message' =>
                        'At least 3 months of sales data are required for forecasting.'
                ], 422);
            }

            // Prepare historical data for Python ML service.
            $historical = $monthlySales->map(function ($row) {

                return [
                    'month' => $row->month,
                    'revenue' => (float) $row->revenue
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

            // Call Python forecasting service.
            $response = Http::connectTimeout(10)
                ->timeout(60)
                ->post(
                    $mlUrl . '/forecast',
                    [
                        'monthly_sales' => $historical
                    ]
                );

            // Handle ML service errors.
            if (!$response->successful()) {

                Log::error('Forecast ML service error', [
                    'organization_id' => $organization->id,
                    'dataset_id' => $datasetId,
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Unable to generate sales forecast. Please check the ML service.'
                ], 502);
            }

            $result = $response->json();

            // Validate ML response.
            if (
                !is_array($result) ||
                !isset($result['forecast']) ||
                !is_array($result['forecast'])
            ) {
                throw new RuntimeException(
                    'Invalid response received from ML service.'
                );
            }

            // Return forecast.
            return response()->json([
                'success' => true,

                'historical' => $result['historical'] ?? $historical,

                'forecast' => $result['forecast'],

                'average_predicted_revenue' =>
                    $result['average_predicted_revenue'] ?? 0,

                'final_predicted_revenue' =>
                    $result['final_predicted_revenue'] ?? 0,

                'expected_growth_percentage' =>
                    $result['expected_growth_percentage'] ?? null,

                'trend' => $result['trend'] ?? 'Stable',

                'insight' => $result['insight'] ?? ''
            ]);

        } catch (Throwable $e) {

            Log::error('Sales forecast error', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Sales forecast generation failed.'
            ], 500);
        }
    }
}
