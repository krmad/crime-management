<?php

namespace App\Models;

use App\Casts\UtcDateTime;
use App\Enums\GunshotAlertStatus;
use Database\Factories\GunshotAlertAuditFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Guarded(['*'])]
class GunshotAlertAudit extends Model
{
    /** @use HasFactory<GunshotAlertAuditFactory> */
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'from_status' => GunshotAlertStatus::class,
            'to_status' => GunshotAlertStatus::class,
            'created_at' => UtcDateTime::class,
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Gunshot alert audit records are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Gunshot alert audit records are append-only.');
        });
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(GunshotAlert::class, 'alert_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
