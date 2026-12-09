<?php

namespace App\Models;

use Database\Factories\PreventionThresholdAlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'threshold_id',
    'area_key',
    'window_start',
    'window_end',
    'incident_count',
    'threshold_count',
    'window_minutes',
])]
class PreventionThresholdAlert extends Model
{
    /** @use HasFactory<PreventionThresholdAlertFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'window_start' => 'datetime',
            'window_end' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function threshold(): BelongsTo
    {
        return $this->belongsTo(PreventionThreshold::class, 'threshold_id');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }
}
