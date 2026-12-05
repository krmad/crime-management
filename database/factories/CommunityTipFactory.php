<?php

namespace Database\Factories;

use App\Enums\TipStatus;
use App\Models\CommunityTip;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CommunityTip>
 */
class CommunityTipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tracking_token' => Str::random(32),
            'description' => fake()->sentence(18),
            'location' => 'Downtown District',
            'area_key' => 'downtown district',
            'contact' => null,
            'status' => TipStatus::New,
            'status_changed_at' => null,
        ];
    }

    public function withStatus(TipStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'status_changed_at' => now(),
        ]);
    }
}
