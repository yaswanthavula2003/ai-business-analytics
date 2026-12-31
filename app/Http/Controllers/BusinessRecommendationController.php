<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\SalesRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class BusinessRecommendationController extends Controller
{
    /**
     * Get the current organization.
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
     * Generate business recommendations using AI.
     */
    public function generate(Request $request)
    {
        $organization = $this->getOrganization($request);

        // Validate incoming filters.
        $validated = $request->validate([
            'dataset_id' => 'nullable|integer|min:1',
            'period' => 'nullable|in:all,today,last7,last30,this_month,custom',
            'from_date' => 'nullable|required_if:period,custom|date_format:Y-m-d',
            'to_date' => 'nullable|required_if:period,custom|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        try {

            set_time_limit(180);

            $datasetId = $validated['dataset_id'] ?? null;

            $period = $validated['period'] ?? 'all';

            // Verify dataset ownership.
            if ($datasetId !== null) {

                $datasetExists = Dataset::where('id', $datasetId)
                    ->where('organization_id', $organization->id)
                    ->exists();

                if (!$datasetExists) {
                    abort(404, 'Dataset not found in the selected organization.');
                }
            }

            // Determine selected date range.
            $startDate = null;
            $endDate = null;

            switch ($period) {

                case 'today':

                    $startDate = Carbon::today()->toDateString();
                    $endDate = Carbon::today()->toDateString();

                    break;

                case 'last7':

                    $startDate = Carbon::today()
                        ->subDays(6)
                        ->toDateString();

                    $endDate = Carbon::today()->toDateString();

                    break;

                case 'last30':

                    $startDate = Carbon::today()
                        ->subDays(29)
                        ->toDateString();

                    $endDate = Carbon::today()->toDateString();

                    break;

                case 'this_month':

                    $startDate = Carbon::now()
                        ->startOfMonth()
                        ->toDateString();

                    $endDate = Carbon::today()->toDateString();

                    break;

                case 'custom':

                    $startDate = $validated['from_date'];
                    $endDate = $validated['to_date'];

                    break;
            }

            // Base query restricted to the current organization.
            $salesQuery = SalesRecord::query()
                ->whereHas('dataset', function ($query) use ($organization) {

                    $query->where(
                        'organization_id',
                        $organization->id
                    );

                });

            // Optional dataset filter.
            if ($datasetId !== null) {

                $salesQuery->where('dataset_id', $datasetId);

            }

            // Optional date filter.
            if ($startDate && $endDate) {

                $salesQuery->whereBetween('sale_date', [
                    $startDate,
                    $endDate
                ]);

            }

            // Calculate business KPIs.
            $totalRevenue = (clone $salesQuery)
                ->sum('total_amount');

            $totalProfit = (clone $salesQuery)
                ->sum('profit');

            $totalSales = (clone $salesQuery)
                ->count();

            // Get low-profit products.
            $products = (clone $salesQuery)
                ->selectRaw('
                    product_name,
                    SUM(quantity) as total_quantity,
                    SUM(total_amount) as revenue,
                    SUM(profit) as profit
                ')
                ->groupBy('product_name')
                ->orderBy('profit', 'asc')
                ->limit(10)
                ->get();

            // Get category performance.
            $categories = (clone $salesQuery)
                ->selectRaw("
                    COALESCE(category, 'Other') as category,
                    SUM(total_amount) as revenue,
                    SUM(profit) as profit
                ")
                ->groupBy('category')
                ->orderBy('profit', 'asc')
                ->limit(10)
                ->get();

            // Stop if there is no sales data.
            if ($totalSales === 0) {

                return response()->json([
                    'success' => false,
                    'message' => 'No sales records found for the selected filters.'
                ], 404);

            }

            // Prepare verified business data.
            $businessData = [

                'organization' => $organization->name,

                'period' => $period,

                'start_date' => $startDate,

                'end_date' => $endDate,

                'total_revenue' => round((float) $totalRevenue, 2),

                'total_profit' => round((float) $totalProfit, 2),

                'total_sales_records' => $totalSales,

                'profit_margin_percentage' => $totalRevenue > 0
                    ? round(
                        ($totalProfit / $totalRevenue) * 100,
                        2
                    )
                    : 0,

                'products' => $products->toArray(),

                'categories' => $categories->toArray(),

            ];

            // Prepare AI prompt.
            $prompt = "
You are an experienced business analytics consultant.

Analyze the following actual business sales data for the organization:

" . json_encode(
                $businessData,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            ) . "

Generate practical business recommendations using only the supplied data.

Use these headings:

1. Overall Business Performance
2. Low-Profit Products
3. Category Recommendations
4. Revenue Growth Opportunities
5. Profit Improvement Strategies
6. Business Risks
7. Top 5 Actionable Recommendations

Rules:
- Use the actual figures supplied.
- Do not invent products, values, or business facts.
- Clearly explain why each recommendation is useful.
- If a conclusion cannot be supported by the data, say so.
- Keep the report concise and easy to understand.
";

            // Get local AI configuration.
            $llamaUrl = config('services.llama.url');

            $llamaModel = config('services.llama.model');

            if (empty($llamaUrl) || empty($llamaModel)) {

                throw new \RuntimeException(
                    'Local AI service configuration is missing.'
                );

            }

            // Send request to local Qwen AI.
            $response = Http::connectTimeout(10)
                ->timeout(160)
                ->post(
                    rtrim($llamaUrl, '/') . '/v1/chat/completions',
                    [
                        'model' => $llamaModel,

                        'messages' => [
                            [
                                'role' => 'user',
                                'content' => $prompt
                            ]
                        ],

                        'temperature' => 0.2,

                        'max_tokens' => 500,

                        'stream' => false
                    ]
                );

            $response->throw();

            // Extract AI response.
            $recommendations = $response->json(
                'choices.0.message.content'
            );

            // Validate AI response.
            if (
                !is_string($recommendations) ||
                trim($recommendations) === ''
            ) {

                throw new \RuntimeException(
                    'The AI server returned an invalid recommendation.'
                );

            }

            return response()->json([
                'success' => true,
                'recommendations' => trim($recommendations)
            ]);

        } catch (HttpExceptionInterface $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Business recommendations failed', [

                'organization_id' => $organization->id,

                'dataset_id' => $validated['dataset_id'] ?? null,

                'period' => $validated['period'] ?? 'all',

                'error' => $e->getMessage()

            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to generate business recommendations. Please check the AI service and try again.'
            ], 500);

        }
    }
}
