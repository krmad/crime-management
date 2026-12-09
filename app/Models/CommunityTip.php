<?php

namespace App\Models;

use App\Enums\TipStatus;
use Database\Factories\CommunityTipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'tracking_token',
    'description',
    'location',
    'area_key',
    'contact',
    'status',
    'status_changed_at',
])]
#[Hidden(['contact'])]
class CommunityTip extends Model
{
    /** @use HasFactory<CommunityTipFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => TipStatus::New->value,
    ];

    protected static function booted(): void
    {
        static::creating(function (CommunityTip $tip): void {
            if (filled($tip->tracking_token)) {
                return;
            }

            $tip->tracking_token = Str::random(32);
        });
    }

    protected function casts(): array
    {
        return [
            'status' => TipStatus::class,
            'status_changed_at' => 'datetime',
            'contact' => 'encrypted',
        ];
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(CommunityTipStatusHistory::class, 'tip_id');
    }
}
