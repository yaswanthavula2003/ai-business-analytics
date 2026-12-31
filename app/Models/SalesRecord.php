<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesRecord extends Model
{
    protected $fillable = [
        'dataset_id',
        'customer_id',
        'customer_name',
        'sale_date',
        'product_name',
        'category',
        'quantity',
        'unit_price',
        'total_amount',
        'cost_amount',
        'profit',
        'source_row',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'metadata' => 'array',
            'unit_price' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'cost_amount' => 'decimal:2',
            'profit' => 'decimal:2',
        ];
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(Dataset::class);
    }
}
