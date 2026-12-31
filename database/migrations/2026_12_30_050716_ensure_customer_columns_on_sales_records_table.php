<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('sales_records', 'customer_id')) {
            Schema::table('sales_records', function (Blueprint $table) {
                $table->string('customer_id')->nullable();
            });
        }

        if (!Schema::hasColumn('sales_records', 'customer_name')) {
            Schema::table('sales_records', function (Blueprint $table) {
                $table->string('customer_name')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep existing customer data safe.
    }
};
