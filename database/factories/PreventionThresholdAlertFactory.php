<?php

namespace Database\Factories;

use App\Models\PreventionThreshold;
use App\Models\PreventionThresholdAlert;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreventionThresholdAlert>
 */
class PreventionThresholdAlertFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'threshold_id' => PreventionThreshold::factory(),
            'area_key' => 'downtown district',
            'window_start' => now()->subDay(),
            'window_end' => now(),
            'incident_count' => 5,
            'threshold_count' => 5,
            'window_minutes' => 1440,
        ];
    }

    public function forThreshold(PreventionThreshold $threshold): static
    {
        return $this->state(fn () => [
            'threshold_id' => $threshold->getKey(),
            'area_key' => $threshold->area_key,
            'threshold_count' => $threshold->incident_count,
            'window_minutes' => $threshold->window_minutes,
        ]);
    }
}
