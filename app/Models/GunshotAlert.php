<?php

namespace App\Models;

use App\Casts\UtcDateTime;
use App\Enums\GunshotAlertStatus;
use Database\Factories\GunshotAlertFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'sensor_id',
    'detected_at',
    'latitude',
    'longitude',
    'confidence',
    'audio_url',
    'status',
    'dedup_group_id',
    'is_primary',
    'low_confidence',
    'linked_case_id',
    'is_test',
])]
class GunshotAlert extends Model
{
    /** @use HasFactory<GunshotAlertFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => GunshotAlertStatus::New->value,
        'is_primary' => false,
        'low_confidence' => false,
        'is_test' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => GunshotAlertStatus::class,
            'detected_at' => UtcDateTime::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'confidence' => 'decimal:3',
            'is_primary' => 'boolean',
            'low_confidence' => 'boolean',
            'is_test' => 'boolean',
        ];
    }

    #[Scope]
    protected function streamable(Builder $query): void
    {
        $query->where('is_primary', true)->where('low_confidence', false);
    }

    public function sensor(): BelongsTo
    {
        return $this->belongsTo(GunshotSensor::class, 'sensor_id');
    }

    public function linkedCase(): BelongsTo
    {
        return $this->belongsTo(CrimeCase::class, 'linked_case_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(GunshotAlertAudit::class, 'alert_id');
    }
}
