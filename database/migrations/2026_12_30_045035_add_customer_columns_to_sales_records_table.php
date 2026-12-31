<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_records', function (Blueprint $table) {
            if (!Schema::hasColumn('sales_records', 'customer_id')) {
                $table->string('customer_id')->nullable();
            }

            if (!Schema::hasColumn('sales_records', 'customer_name')) {
                $table->string('customer_name')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales_records', function (Blueprint $table) {
            $table->dropColumn(['customer_id', 'customer_name']);
        });
    }
};
