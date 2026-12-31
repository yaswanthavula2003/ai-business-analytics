<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\SalesRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use RuntimeException;
use Throwable;

class DashboardAIController extends Controller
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
        $query = SalesRecord::whereHas(
            'dataset',
            function ($datasetQuery) use ($organization) {
                $datasetQuery->where(
                    'organization_id',
                    $organization->id
                );
            }
        );

        if ($datasetId !== null) {
            $query->where('dataset_id', $datasetId);
        }

        return $query;
    }

    /**
     * Generate AI dashboard insights.
     */
    public function generate(Request $request)
    {
        $organization = $this->getOrganization($request);

        // Validate filters.
        $validated = $request->validate([
            'dataset_id' => 'nullable|integer|min:1',

            'period' => 'nullable|in:all,today,last7,last30,this_month,custom',

            'from_date' => 'nullable|required_if:period,custom|date_format:Y-m-d',

            'to_date' => 'nullable|required_if:period,custom|date_format:Y-m-d|after_or_equal:from_date',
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

        set_time_limit(180);

        try {

            $period = $validated['period'] ?? 'all';

            // Calculate date range.
            $startDate = null;
            $endDate = null;

            switch ($period) {

                case 'today':
                    $startDate = Carbon::today()->toDateString();
                    $endDate = Carbon::today()->toDateString();
                    break;

                case 'last7':
                    $startDate = Carbon::today()->subDays(6)->toDateString();
                    $endDate = Carbon::today()->toDateString();
                    break;

                case 'last30':
                    $startDate = Carbon::today()->subDays(29)->toDateString();
                    $endDate = Carbon::today()->toDateString();
                    break;

                case 'this_month':
                    $startDate = Carbon::now()->startOfMonth()->toDateString();
                    $endDate = Carbon::today()->toDateString();
                    break;

                case 'custom':
                    $startDate = $validated['from_date'];
                    $endDate = $validated['to_date'];
                    break;
            }

            // Organization-specific cache key.
            $cacheKey = 'dashboard_ai_insights_' . md5(json_encode([
                'organization_id' => $organization->id,
                'dataset_id' => $datasetId,
                'period' => $period,
                'from_date' => $startDate,
                'to_date' => $endDate,
            ]));

            $insights = Cache::remember(
                $cacheKey,
                now()->addMinutes(30),

                function () use (
                    $organization,
                    $datasetId,
                    $period,
                    $startDate,
                    $endDate
                ) {

                    // Organization-restricted sales query.
                    $salesQuery = $this->getOrganizationSalesQuery(
                        $organization,
                        $datasetId
                    );

                    // Apply date filter.
                    if ($startDate && $endDate) {
                        $salesQuery->whereBetween('sale_date', [
                            $startDate,
                            $endDate
                        ]);
                    }

                    // KPI calculations.
                    $totalRevenue = (clone $salesQuery)
                        ->sum('total_amount');

                    $totalProfit = (clone $salesQuery)
                        ->sum('profit');

                    $totalSales = (clone $salesQuery)
                        ->count();

                    $totalQuantity = (clone $salesQuery)
                        ->sum('quantity');

                    $profitMargin = $totalRevenue > 0
                        ? ($totalProfit / $totalRevenue) * 100
                        : 0;

                    // Category analysis.
                    $categories = (clone $salesQuery)
                        ->select(
                            DB::raw("COALESCE(category, 'Other') as category"),
                            DB::raw('SUM(total_amount) as revenue'),
                            DB::raw('SUM(profit) as profit')
                        )
                        ->groupBy('category')
                        ->orderByDesc('revenue')
                        ->limit(5)
                        ->get();

                    // Top products.
                    $topProducts = (clone $salesQuery)
                        ->select(
                            'product_name',
                            DB::raw('SUM(quantity) as quantity'),
                            DB::raw('SUM(total_amount) as revenue'),
                            DB::raw('SUM(profit) as profit')
                        )
                        ->groupBy('product_name')
                        ->orderByDesc('revenue')
                        ->limit(5)
                        ->get();

                    // Prepare business data.
                    $businessData = [
                        'organization' => $organization->name,
                        'dataset_id' => $datasetId,
                        'date_period' => $period,
                        'start_date' => $startDate,
                        'end_date' => $endDate,

                        'total_revenue' => round($totalRevenue, 2),
                        'total_profit' => round($totalProfit, 2),
                        'total_sales_records' => $totalSales,
                        'total_quantity_sold' => $totalQuantity,

                        'profit_margin_percentage' => round(
                            $profitMargin,
                            2
                        ),

                        'categories' => $categories,
                        'top_products' => $topProducts,
                    ];

                    // Prepare AI prompt.
                    $prompt = "
You are an experienced business data analyst.

Organization: {$organization->name}

Analyse the following actual business sales data.

BUSINESS DATA:
" . json_encode(
                        $businessData,
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
                    ) . "

Prepare a clear business analysis using these sections:

1. Executive Summary
2. Revenue and Profit Analysis
3. Best Performing Product
4. Category Performance
5. Business Opportunities
6. Potential Business Risks
7. Five Actionable Business Recommendations

Instructions:
- Use only the supplied business data.
- Do not invent missing figures.
- Explain results in simple business language.
- Mention actual revenue and profit values.
- If there are no sales records, clearly explain that there is insufficient data.
- Keep the response concise and useful.
";

                    // Call local Qwen AI.
                    $response = Http::connectTimeout(10)
                        ->timeout(160)
                        ->post(
                            rtrim(config('services.llama.url'), '/')
                                . '/v1/chat/completions',
                            [
                                'model' => config('services.llama.model'),

                                'messages' => [
                                    [
                                        'role' => 'user',
                                        'content' => $prompt,
                                    ],
                                ],

                                'temperature' => 0.2,
                                'max_tokens' => 500,
                                'stream' => false,
                            ]
                        );

                    $response->throw();

                    $content = $response->json(
                        'choices.0.message.content'
                    );

                    if (!is_string($content) || trim($content) === '') {
                        throw new RuntimeException(
                            'The AI model returned an empty response.'
                        );
                    }

                    return trim($content);
                }
            );

            return response()->json([
                'success' => true,
                'insights' => $insights,
            ]);

        } catch (Throwable $e) {

            Log::error('Dashboard AI Insights Error', [
                'organization_id' => $organization->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to generate AI insights. Please check the AI service.'
            ], 500);
        }
    }
}
