<?php

namespace Database\Factories;

use App\Models\PreventionThreshold;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreventionThreshold>
 */
class PreventionThresholdFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'area_key' => fake()->unique()->slug(2),
            'window_minutes' => 1440,
            'incident_count' => 5,
            'cooldown_minutes' => 60,
            'is_active' => true,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function forArea(string $areaKey): static
    {
        return $this->state(fn () => [
            'area_key' => $areaKey,
        ]);
    }
}
