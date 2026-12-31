<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\SalesRecord;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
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
     * Build an organization-scoped sales query.
     */
    private function getOrganizationSalesQuery($organization)
    {
        return SalesRecord::query()
            ->whereHas('dataset', function ($query) use ($organization) {
                $query->where(
                    'organization_id',
                    $organization->id
                );
            });
    }

    /**
     * Display the business analytics dashboard.
     */
    public function index(Request $request)
    {
        // Get current organization.
        $organization = $this->getOrganization($request);

        $organizationId = $organization->id;

        // Validate dashboard filters.
        $validated = $request->validate([
            'dataset_id' => 'nullable|integer|min:1',

            'period' => 'nullable|in:all,7,30,90,today,last7,last30,this_month,custom',

            'from_date' => 'required_if:period,custom|nullable|date_format:Y-m-d',

            'to_date' => 'required_if:period,custom|nullable|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        // Load only current organization's datasets.
        $datasets = Dataset::where('organization_id', $organizationId)
            ->latest()
            ->get();

        $selectedDataset = $validated['dataset_id'] ?? null;

        // Verify selected dataset ownership.
        if ($selectedDataset !== null) {

            $datasetExists = Dataset::where('id', $selectedDataset)
                ->where('organization_id', $organizationId)
                ->exists();

            if (!$datasetExists) {
                abort(404, 'Dataset not found in this organization.');
            }
        }

        // Get selected period.
        $filterPeriod = $validated['period'] ?? 'all';

        $startDate = null;

        $endDate = null;

        // Calculate date range.
        switch ($filterPeriod) {

            case 'today':

                $startDate = Carbon::today()->toDateString();

                $endDate = Carbon::today()->toDateString();

                break;

            case '7':
            case 'last7':

                $startDate = Carbon::today()
                    ->subDays(6)
                    ->toDateString();

                $endDate = Carbon::today()->toDateString();

                break;

            case '30':
            case 'last30':

                $startDate = Carbon::today()
                    ->subDays(29)
                    ->toDateString();

                $endDate = Carbon::today()->toDateString();

                break;

            case '90':

                $startDate = Carbon::today()
                    ->subDays(89)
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

        // Base sales query restricted to current organization.
        $salesQuery = $this->getOrganizationSalesQuery($organization);

        // Apply selected dataset filter.
        if ($selectedDataset !== null) {

            $salesQuery->where('dataset_id', $selectedDataset);

        }

        // Apply date filter.
        if ($startDate && $endDate) {

            $salesQuery->whereBetween('sale_date', [
                $startDate,
                $endDate
            ]);

        }

        // --------------------------------
        // KPI CALCULATIONS
        // --------------------------------

        $totalRevenue = (clone $salesQuery)
            ->sum('total_amount');

        $totalProfit = (clone $salesQuery)
            ->sum('profit');

        $totalSales = (clone $salesQuery)
            ->count();

        // Number of datasets containing matching sales records.
        $totalDatasets = (clone $salesQuery)
            ->distinct()
            ->count('dataset_id');

        // --------------------------------
        // MONTHLY REVENUE AND PROFIT
        // --------------------------------

        $monthlyData = (clone $salesQuery)
            ->whereNotNull('sale_date')
            ->select(
                DB::raw("TO_CHAR(sale_date, 'Mon YYYY') as month"),

                DB::raw("DATE_TRUNC('month', sale_date) as month_order"),

                DB::raw('SUM(total_amount) as revenue'),

                DB::raw('SUM(profit) as profit')
            )
            ->groupBy('month', 'month_order')
            ->orderBy('month_order')
            ->get();

        $monthlyLabels = $monthlyData
            ->pluck('month')
            ->values();

        $monthlyRevenue = $monthlyData
            ->pluck('revenue')
            ->values();

        $monthlyProfit = $monthlyData
            ->pluck('profit')
            ->values();

        // --------------------------------
        // CATEGORY REVENUE
        // --------------------------------

        $categoryData = (clone $salesQuery)
            ->select(
                DB::raw("
                    COALESCE(NULLIF(category, ''), 'Other') as category
                "),

                DB::raw('SUM(total_amount) as revenue')
            )
            ->groupBy('category')
            ->orderByDesc('revenue')
            ->get();

        $categoryLabels = $categoryData
            ->pluck('category')
            ->values();

        $categoryRevenue = $categoryData
            ->pluck('revenue')
            ->values();

        // --------------------------------
        // TOP FIVE PRODUCTS
        // --------------------------------

        $topProducts = (clone $salesQuery)
            ->select(
                'product_name',

                DB::raw('SUM(quantity) as total_quantity'),

                DB::raw('SUM(total_amount) as total_revenue'),

                DB::raw('SUM(profit) as total_profit')
            )
            ->groupBy('product_name')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->get();

        $productLabels = $topProducts
            ->pluck('product_name')
            ->values();

        $productQuantities = $topProducts
            ->pluck('total_quantity')
            ->values();

        // --------------------------------
        // RECENT ORGANIZATION ACTIVITIES
        // --------------------------------

        $recentActivities = ActivityLog::with('user')
            ->where('organization_id', $organizationId)
            ->latest()
            ->limit(5)
            ->get();

        // AI insights are generated separately.
        $aiInsights = null;

        $aiError = null;

        // Return dashboard view.
        return view('dashboard', compact(

            'organization',

            'datasets',

            'selectedDataset',

            'filterPeriod',

            'startDate',

            'endDate',

            'totalRevenue',

            'totalProfit',

            'totalSales',

            'totalDatasets',

            'monthlyLabels',

            'monthlyRevenue',

            'monthlyProfit',

            'categoryLabels',

            'categoryRevenue',

            'productLabels',

            'productQuantities',

            'topProducts',

            'recentActivities',

            'aiInsights',

            'aiError'

        ));
    }
}
