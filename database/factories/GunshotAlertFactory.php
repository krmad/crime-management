<?php

namespace Database\Factories;

use App\Enums\GunshotAlertStatus;
use App\Models\GunshotAlert;
use App\Models\GunshotSensor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GunshotAlert>
 */
class GunshotAlertFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sensor_id' => GunshotSensor::factory(),
            'detected_at' => now()->utc(),
            'latitude' => 9.0300000,
            'longitude' => 38.7400000,
            'confidence' => 0.900,
            'audio_url' => null,
            'status' => GunshotAlertStatus::New,
            'dedup_group_id' => (string) Str::uuid(),
            'is_primary' => true,
            'low_confidence' => false,
            'linked_case_id' => null,
            'is_test' => false,
        ];
    }

    public function forSensor(GunshotSensor $sensor): static
    {
        return $this->state(fn () => [
            'sensor_id' => $sensor->getKey(),
        ]);
    }

    public function withConfidence(float $confidence): static
    {
        return $this->state(fn () => [
            'confidence' => $confidence,
        ]);
    }

    public function lowConfidence(): static
    {
        return $this->state(fn () => [
            'low_confidence' => true,
        ]);
    }

    public function testAlert(): static
    {
        return $this->state(fn () => [
            'is_test' => true,
        ]);
    }
}
