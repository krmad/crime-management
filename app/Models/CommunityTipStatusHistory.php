<?php

namespace App\Models;

use App\Enums\TipStatus;
use Database\Factories\CommunityTipStatusHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Guarded(['*'])]
class CommunityTipStatusHistory extends Model
{
    /** @use HasFactory<CommunityTipStatusHistoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'previous_status' => TipStatus::class,
            'new_status' => TipStatus::class,
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Tip status history records are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Tip status history records are append-only.');
        });
    }

    public function tip(): BelongsTo
    {
        return $this->belongsTo(CommunityTip::class, 'tip_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
