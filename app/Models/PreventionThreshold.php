<?php

namespace App\Models;

use Database\Factories\PreventionThresholdFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'area_key',
    'window_minutes',
    'incident_count',
    'cooldown_minutes',
    'is_active',
    'created_by',
    'updated_by',
])]
class PreventionThreshold extends Model
{
    /** @use HasFactory<PreventionThresholdFactory> */
    use HasFactory;

    protected $attributes = [
        'is_active' => true,
        'cooldown_minutes' => 60,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'window_minutes' => 'integer',
            'incident_count' => 'integer',
            'cooldown_minutes' => 'integer',
        ];
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(PreventionThresholdAudit::class, 'threshold_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(PreventionThresholdAlert::class, 'threshold_id');
    }
}
