<?php

namespace App\Http\Controllers;

use App\Models\Dataset;
use App\Models\SalesRecord;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Throwable;

class SalesExportController extends Controller
{
    protected ActivityLogger $activityLogger;

    public function __construct(ActivityLogger $activityLogger)
    {
        $this->activityLogger = $activityLogger;
    }

    public function export(Request $request)
    {
        // Get current organization
        $organization = $request->attributes->get('currentOrganization');

        if (!$organization) {
            abort(403, 'No organization selected.');
        }

        $organizationId = $organization->id;

        // Validate filters
        $validated = $request->validate([
            'dataset_id' => 'nullable|integer|min:1',
            'period' => 'nullable|in:all,7,30,90,today,last7,last30,this_month,custom',
            'from_date' => 'required_if:period,custom|nullable|date_format:Y-m-d',
            'to_date' => 'required_if:period,custom|nullable|date_format:Y-m-d|after_or_equal:from_date',
        ]);

        $selectedDataset = $validated['dataset_id'] ?? null;
        $period = $validated['period'] ?? 'all';

        // Verify selected dataset belongs to current organization
        if ($selectedDataset) {
            $exists = Dataset::where('id', $selectedDataset)
                ->where('organization_id', $organizationId)
                ->exists();

            if (!$exists) {
                abort(404, 'Dataset not found.');
            }
        }

        // Calculate date range
        $startDate = null;
        $endDate = null;

        switch ($period) {
            case 'today':
                $startDate = Carbon::today()->toDateString();
                $endDate = Carbon::today()->toDateString();
                break;

            case '7':
            case 'last7':
                $startDate = Carbon::today()->subDays(6)->toDateString();
                $endDate = Carbon::today()->toDateString();
                break;

            case '30':
            case 'last30':
                $startDate = Carbon::today()->subDays(29)->toDateString();
                $endDate = Carbon::today()->toDateString();
                break;

            case '90':
                $startDate = Carbon::today()->subDays(89)->toDateString();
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

        // Organization-restricted sales query
        $salesQuery = SalesRecord::whereHas('dataset', function ($query) use ($organizationId) {
            $query->where('organization_id', $organizationId);
        });

        // Dataset filter
        if ($selectedDataset) {
            $salesQuery->where('dataset_id', $selectedDataset);
        }

        // Date filter
        if ($startDate && $endDate) {
            $salesQuery->whereBetween('sale_date', [
                $startDate,
                $endDate
            ]);
        }

        // Count records before export
        $exportCount = (clone $salesQuery)->count();

        // Generate filename
        $filename = 'sales_export_' . now()->format('Y_m_d_His') . '.csv';

        // Activity log
        try {
            $this->activityLogger->log(
                'sales_csv_exported',
                'Sales data exported as CSV.',
                [
                    'filename' => $filename,
                    'dataset_id' => $selectedDataset,
                    'period' => $period,
                    'from_date' => $startDate,
                    'to_date' => $endDate,
                    'exported_records' => $exportCount,
                ]
            );
        } catch (Throwable $e) {
            report($e);
        }

        // Download CSV
        return response()->streamDownload(function () use ($salesQuery) {

            $file = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility
            fwrite($file, "\xEF\xBB\xBF");

            // CSV headers
            fputcsv($file, [
                'Sale ID',
                'Sale Date',
                'Product Name',
                'Category',
                'Quantity',
                'Unit Price',
                'Cost Amount',
                'Total Amount',
                'Profit'
            ]);

            // Export records in chunks
            $salesQuery->orderBy('id')->chunk(500, function ($records) use ($file) {

                foreach ($records as $record) {

                    fputcsv($file, [
                        $record->id,
                        $record->sale_date,
                        $this->safeCsvText($record->product_name),
                        $this->safeCsvText($record->category),
                        $record->quantity,
                        $record->unit_price,
                        $record->cost_amount,
                        $record->total_amount,
                        $record->profit
                    ]);
                }
            });

            fclose($file);

        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Protect text fields against CSV formula injection.
     */
    private function safeCsvText($value): string
    {
        $value = (string) ($value ?? '');

        if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }

        return $value;
    }
}
