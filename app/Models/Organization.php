<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    /**
     * Fields allowed for mass assignment.
     */
    protected $fillable = [
        'name',
        'email',
        'industry',
        'phone',
    ];

    /**
     * Organization has many users through organization_user.
     *
     * Each user has an organization-specific role.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'organization_user',
            'organization_id',
            'user_id'
        )
        ->withPivot('role')
        ->withTimestamps();
    }

    /**
     * Organization has many datasets.
     */
    public function datasets(): HasMany
    {
        return $this->hasMany(Dataset::class, 'organization_id');
    }

    /**
     * Organization has many analytics reports.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(AnalyticsReport::class, 'organization_id');
    }
}
