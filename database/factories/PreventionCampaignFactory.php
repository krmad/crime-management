<?php

namespace Database\Factories;

use App\Enums\CampaignStatus;
use App\Models\PreventionCampaign;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreventionCampaign>
 */
class PreventionCampaignFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'area_key' => 'downtown district',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays(14)->toDateString(),
            'status' => CampaignStatus::Planned,
            'created_by' => null,
        ];
    }

    public function forArea(string $areaKey): static
    {
        return $this->state(fn () => [
            'area_key' => $areaKey,
        ]);
    }
}
