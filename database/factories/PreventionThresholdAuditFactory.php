<?php

namespace Database\Factories;

use App\Enums\ThresholdAuditAction;
use App\Models\PreventionThreshold;
use App\Models\PreventionThresholdAudit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PreventionThresholdAudit>
 */
class PreventionThresholdAuditFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'threshold_id' => PreventionThreshold::factory(),
            'area_key' => 'downtown district',
            'action' => ThresholdAuditAction::Created,
            'changes' => null,
            'actor_id' => null,
            'occurred_at' => now(),
        ];
    }

    public function forThreshold(PreventionThreshold $threshold): static
    {
        return $this->state(fn () => [
            'threshold_id' => $threshold->getKey(),
            'area_key' => $threshold->area_key,
        ]);
    }
}
