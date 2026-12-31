<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization;
use App\Models\Dataset;
use App\Models\SalesRecord;

class SalesDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create a sample organization
        $organization = Organization::create([
            'name' => 'ABC Technologies',
            'email' => 'abc@example.com',
            'industry' => 'Technology',
            'phone' => '9876543210',
        ]);

        // 2. Create a sample dataset
        $dataset = Dataset::create([
            'organization_id' => $organization->id,
            'name' => 'ABC Sales Data',
            'original_filename' => 'sales_data.csv',
            'file_path' => 'sample/sales_data.csv',
            'file_type' => 'csv',
            'status' => 'completed',
            'row_count' => 6,
        ]);

        // 3. Insert sales records
        $sales = [
            [
                'sale_date' => '2026-07-10',
                'product_name' => 'Laptop',
                'category' => 'Electronics',
                'quantity' => 2,
                'unit_price' => 50000,
                'total_amount' => 100000,
                'cost_amount' => 80000,
                'profit' => 20000,
            ],
            [
                'sale_date' => '2026-08-15',
                'product_name' => 'Mobile',
                'category' => 'Electronics',
                'quantity' => 5,
                'unit_price' => 20000,
                'total_amount' => 100000,
                'cost_amount' => 75000,
                'profit' => 25000,
            ],
            [
                'sale_date' => '2026-09-12',
                'product_name' => 'Tablet',
                'category' => 'Electronics',
                'quantity' => 3,
                'unit_price' => 15000,
                'total_amount' => 45000,
                'cost_amount' => 30000,
                'profit' => 15000,
            ],
            [
                'sale_date' => '2026-10-18',
                'product_name' => 'Monitor',
                'category' => 'Accessories',
                'quantity' => 4,
                'unit_price' => 10000,
                'total_amount' => 40000,
                'cost_amount' => 28000,
                'profit' => 12000,
            ],
            [
                'sale_date' => '2026-11-20',
                'product_name' => 'Keyboard',
                'category' => 'Accessories',
                'quantity' => 10,
                'unit_price' => 2000,
                'total_amount' => 20000,
                'cost_amount' => 12000,
                'profit' => 8000,
            ],
            [
                'sale_date' => '2026-12-05',
                'product_name' => 'Mouse',
                'category' => 'Accessories',
                'quantity' => 10,
                'unit_price' => 1000,
                'total_amount' => 10000,
                'cost_amount' => 5000,
                'profit' => 5000,
            ],
        ];

        foreach ($sales as $sale) {
            SalesRecord::create([
                'dataset_id' => $dataset->id,
                ...$sale,
            ]);
        }

        echo "Sample sales data inserted successfully!";
    }
}
