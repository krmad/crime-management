<?php

namespace App\Models;

use App\Enums\CampaignStatus;
use Database\Factories\PreventionCampaignFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'title',
    'description',
    'area_key',
    'start_date',
    'end_date',
    'status',
    'created_by',
])]
class PreventionCampaign extends Model
{
    /** @use HasFactory<PreventionCampaignFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => CampaignStatus::Planned->value,
    ];

    protected function casts(): array
    {
        return [
            'status' => CampaignStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
