<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BusinessComparisonController extends Controller
{
    /**
     * Get the current organization.
     */
    private function getOrganization(Request $request)
    {
        $organization = $request->attributes->get(
            'currentOrganization'
        );

        if (!$organization) {
            abort(403, 'No organization selected.');
        }

        return $organization;
    }

    /**
     * Build an organization-scoped sales query.
     */
    private function getOrganizationSalesQuery(
        $organization,
        ?int $datasetId = null
    ) {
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
     * Calculate percentage growth.
     */
    private function calculateGrowth(
        $currentValue,
        $previousValue
    ): ?float {

        $currentValue = (float) $currentValue;
        $previousValue = (float) $previousValue;

        // Growth cannot be calculated when previous value is zero.
        if ($previousValue == 0.0) {
            return null;
        }

        return round(
            (($currentValue - $previousValue) / abs($previousValue)) * 100,
            2
        );
    }

    /**
     * Display current versus previous business performance.
     */
    public function index(Request $request)
    {
        // 1. Get current organization.
        $organization = $this->getOrganization($request);

        // 2. Validate request parameters.
        $validated = $request->validate([
            'dataset_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $datasetId = isset($validated['dataset_id'])
            ? (int) $validated['dataset_id']
            : null;

        // 3. Verify selected dataset belongs to organization.
        if ($datasetId !== null) {

            $datasetExists = Dataset::where(
                'id',
                $datasetId
            )
                ->where(
                    'organization_id',
                    $organization->id
                )
                ->exists();

            if (!$datasetExists) {
                abort(
                    404,
                    'Dataset not found in the selected organization.'
                );
            }
        }

        // 4. Define current 30-day period.
        $endDate = Carbon::today();

        $startDate = $endDate->copy()->subDays(29);

        // 5. Define previous 30-day period.
        $previousEndDate = $startDate->copy()->subDay();

        $previousStartDate = $previousEndDate->copy()->subDays(29);

        // 6. Get organization-scoped sales query.
        $baseQuery = $this->getOrganizationSalesQuery(
            $organization,
            $datasetId
        );

        // 7. Calculate current period performance.
        $current = (clone $baseQuery)
            ->whereBetween(
                'sales_records.sale_date',
                [
                    $startDate->toDateString(),
                    $endDate->toDateString(),
                ]
            )
            ->selectRaw('
                COALESCE(SUM(sales_records.total_amount), 0) AS revenue,
                COALESCE(SUM(sales_records.profit), 0) AS profit,
                COUNT(*) AS sales
            ')
            ->first();

        // 8. Calculate previous period performance.
        $previous = (clone $baseQuery)
            ->whereBetween(
                'sales_records.sale_date',
                [
                    $previousStartDate->toDateString(),
                    $previousEndDate->toDateString(),
                ]
            )
            ->selectRaw('
                COALESCE(SUM(sales_records.total_amount), 0) AS revenue,
                COALESCE(SUM(sales_records.profit), 0) AS profit,
                COUNT(*) AS sales
            ')
            ->first();

        // 9. Calculate growth percentages.
        $revenueGrowth = $this->calculateGrowth(
            $current->revenue,
            $previous->revenue
        );

        $profitGrowth = $this->calculateGrowth(
            $current->profit,
            $previous->profit
        );

        $salesGrowth = $this->calculateGrowth(
            $current->sales,
            $previous->sales
        );

        // 10. Return comparison view.
        return view('business-comparison', [

            'current' => $current,

            'previous' => $previous,

            'revenueGrowth' => $revenueGrowth,

            'profitGrowth' => $profitGrowth,

            'salesGrowth' => $salesGrowth,

            'startDate' => $startDate,

            'endDate' => $endDate,

            'previousStartDate' => $previousStartDate,

            'previousEndDate' => $previousEndDate,

        ]);
    }
}
