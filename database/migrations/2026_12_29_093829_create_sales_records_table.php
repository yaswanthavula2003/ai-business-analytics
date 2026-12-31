<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_records', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dataset_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->date('sale_date')->nullable();

            $table->string('product_name')->nullable();
            $table->string('category')->nullable();

            $table->unsignedInteger('quantity')->default(0);

            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('cost_amount', 14, 2)->default(0);
            $table->decimal('profit', 14, 2)->default(0);

            $table->unsignedInteger('source_row')->nullable();

            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['dataset_id', 'sale_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_records');
    }
};
