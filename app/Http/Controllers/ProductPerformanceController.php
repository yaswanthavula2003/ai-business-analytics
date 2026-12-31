<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductPerformanceController extends Controller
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
     * Build an organization-scoped product query.
     */
    private function getProductQuery($organization, Request $request)
    {
        $query = DB::table('sales_records')
            ->join(
                'datasets',
                'sales_records.dataset_id',
                '=',
                'datasets.id'
            )
            ->where('datasets.organization_id', $organization->id);

        // Product search.
        if ($request->filled('product_name')) {
            $query->where(
                'sales_records.product_name',
                'ILIKE',
                '%' . $request->input('product_name') . '%'
            );
        }

        // Category filter.
        if ($request->filled('category')) {
            $query->where(
                'sales_records.category',
                $request->input('category')
            );
        }

        return $query;
    }

    /**
     * Prevent CSV formula injection.
     */
    private function safeCsvText($value)
    {
        $value = (string) ($value ?? '');

        if (preg_match('/^\s*[=+\-@]/', $value)) {
            return "'" . $value;
        }

        return $value;
    }

    /**
     * Display product performance for the selected organization.
     */
    public function index(Request $request)
    {
        $organization = $this->getOrganization($request);

        // Validate search filters.
        $validated = $request->validate([
            'product_name' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
        ]);

        $query = $this->getProductQuery($organization, $request);

        // Aggregate product performance.
        $products = (clone $query)
            ->select(
                'sales_records.product_name',
                DB::raw('SUM(sales_records.quantity) AS total_quantity'),
                DB::raw('SUM(sales_records.total_amount) AS total_revenue'),
                DB::raw('SUM(sales_records.profit) AS total_profit'),
                DB::raw('COUNT(*) AS total_sales')
            )
            ->groupBy('sales_records.product_name')
            ->orderByDesc('total_revenue')
            ->get();

        // Get categories belonging to the current organization.
        $categories = DB::table('sales_records')
            ->join(
                'datasets',
                'sales_records.dataset_id',
                '=',
                'datasets.id'
            )
            ->where('datasets.organization_id', $organization->id)
            ->whereNotNull('sales_records.category')
            ->where('sales_records.category', '<>', '')
            ->distinct()
            ->orderBy('sales_records.category')
            ->pluck('sales_records.category');

        // Calculate summary values.
        $totalProducts = $products->count();

        $totalRevenue = $products->sum('total_revenue');

        $totalProfit = $products->sum('total_profit');

        $totalQuantity = $products->sum('total_quantity');

        return view('product-performance', compact(
            'products',
            'categories',
            'totalProducts',
            'totalRevenue',
            'totalProfit',
            'totalQuantity'
        ));
    }

    /**
     * Export product performance as CSV.
     */
    public function export(Request $request)
    {
        $organization = $this->getOrganization($request);

        // Validate export filters.
        $request->validate([
            'product_name' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
        ]);

        $query = $this->getProductQuery($organization, $request);

        $products = $query
            ->select(
                'sales_records.product_name',
                DB::raw('SUM(sales_records.quantity) AS total_quantity'),
                DB::raw('SUM(sales_records.total_amount) AS total_revenue'),
                DB::raw('SUM(sales_records.profit) AS total_profit'),
                DB::raw('COUNT(*) AS total_sales')
            )
            ->groupBy('sales_records.product_name')
            ->orderByDesc('total_revenue')
            ->get();

        return response()->streamDownload(function () use ($products) {

            $file = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility.
            fwrite($file, "\xEF\xBB\xBF");

            // CSV headings.
            fputcsv($file, [
                'Product Name',
                'Quantity Sold',
                'Total Sales',
                'Revenue',
                'Profit'
            ]);

            // Export product records.
            foreach ($products as $product) {

                fputcsv($file, [
                    $this->safeCsvText($product->product_name),
                    $product->total_quantity,
                    $product->total_sales,
                    $product->total_revenue,
                    $product->total_profit
                ]);
            }

            fclose($file);

        }, 'product-performance.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8'
        ]);
    }
}
