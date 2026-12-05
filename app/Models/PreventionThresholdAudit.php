<?php

namespace App\Models;

use App\Enums\ThresholdAuditAction;
use Database\Factories\PreventionThresholdAuditFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Guarded(['*'])]
class PreventionThresholdAudit extends Model
{
    /** @use HasFactory<PreventionThresholdAuditFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'action' => ThresholdAuditAction::class,
            'changes' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Threshold audit records are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Threshold audit records are append-only.');
        });
    }

    public function threshold(): BelongsTo
    {
        return $this->belongsTo(PreventionThreshold::class, 'threshold_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
