<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsReport extends Model
{
    protected $fillable = [
        'organization_id',
        'created_by',
        'title',
        'report_type',
        'filters',
        'results',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'results' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
