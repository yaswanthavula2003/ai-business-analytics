<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\SalesRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;
use RuntimeException;

class AIAnalyticsController extends Controller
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
        $query = SalesRecord::whereHas('dataset', function ($datasetQuery) use ($organization) {
            $datasetQuery->where(
                'organization_id',
                $organization->id
            );
        });

        if ($datasetId !== null) {
            $query->where('dataset_id', $datasetId);
        }

        return $query;
    }

    /**
     * Display AI assistant.
     */
    public function index(Request $request)
    {
        $organization = $this->getOrganization($request);

        $datasets = Dataset::where(
            'organization_id',
            $organization->id
        )->latest()->get();

        return view('ai-assistant', compact(
            'datasets',
            'organization'
        ));
    }

    /**
     * Ask AI business analytics questions.
     */
    public function ask(Request $request)
    {
        $organization = $this->getOrganization($request);

        // Validate user input.
        $validated = $request->validate([
            'question' => 'required|string|max:1000',
            'dataset_id' => 'nullable|integer|min:1',
        ]);

        $question = $validated['question'];
        $datasetId = $validated['dataset_id'] ?? null;

        // Verify dataset belongs to current organization.
        if ($datasetId !== null) {

            $datasetExists = Dataset::where(
                'organization_id',
                $organization->id
            )
                ->where('id', $datasetId)
                ->exists();

            if (!$datasetExists) {
                abort(404, 'Dataset not found in this organization.');
            }
        }

        // Get organization-restricted sales query.
        $salesQuery = $this->getOrganizationSalesQuery(
            $organization,
            $datasetId
        );

        // Business KPIs.
        $totalRevenue = (clone $salesQuery)->sum('total_amount');

        $totalProfit = (clone $salesQuery)->sum('profit');

        $totalRecords = (clone $salesQuery)->count();

        $totalQuantity = (clone $salesQuery)->sum('quantity');

        // Top products.
        $topProducts = (clone $salesQuery)
            ->select(
                'product_name',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(total_amount) as total_revenue'),
                DB::raw('SUM(profit) as total_profit')
            )
            ->groupBy('product_name')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();

        // Category performance.
        $categories = (clone $salesQuery)
            ->select(
                DB::raw("COALESCE(category, 'Other') as category"),
                DB::raw('SUM(total_amount) as revenue'),
                DB::raw('SUM(profit) as profit')
            )
            ->groupBy('category')
            ->orderByDesc('revenue')
            ->get();

        // Prepare business data.
        $businessData = [
            'organization' => $organization->name,
            'total_revenue' => $totalRevenue,
            'total_profit' => $totalProfit,
            'total_sales_records' => $totalRecords,
            'total_units_sold' => $totalQuantity,
            'top_products' => $topProducts,
            'category_performance' => $categories,
        ];

        // Prepare prompt for local Qwen AI.
        $prompt = "
You are an AI Business Analytics Assistant.

Analyze the supplied business data and answer the user's question.

Business data:
" . json_encode(
            $businessData,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        ) . "

Rules:
1. Use the supplied figures accurately.
2. Do not invent business figures.
3. If information is insufficient, say so.
4. Explain results in simple business language.
5. Format currency in Indian Rupees (INR).
6. Do not claim access to data that was not supplied.

User question:
" . $question;

        try {

            // Connect to local llama.cpp / Qwen server.
            $response = Http::timeout(180)->post(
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
                    'max_tokens' => 700,
                ]
            );

            $response->throw();

            $answer = $response->json(
                'choices.0.message.content'
            );

            if (!is_string($answer) || trim($answer) === '') {
                throw new RuntimeException(
                    'Local AI returned an empty response.'
                );
            }

            // Reload only current organization's datasets.
            $datasets = Dataset::where(
                'organization_id',
                $organization->id
            )->latest()->get();

            return view('ai-assistant', compact(
                'datasets',
                'question',
                'answer',
                'datasetId',
                'organization'
            ));

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'AI connection failed. Check whether the llama.cpp server is running.'
                );
        }
    }
}
