<?php

namespace Database\Factories;

use App\Enums\GunshotSensorStatus;
use App\Models\GunshotSensor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GunshotSensor>
 */
class GunshotSensorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $key = GunshotSensor::generateApiKey();

        return [
            'name' => fake()->company().' Sensor',
            'area_key' => 'downtown district',
            'latitude' => 9.0300000,
            'longitude' => 38.7400000,
            'status' => GunshotSensorStatus::Active,
            'last_heartbeat_at' => null,
            'api_key_prefix' => $key['prefix'],
            'api_key_hash' => $key['hash'],
        ];
    }

    public function forArea(string $areaKey): static
    {
        return $this->state(fn () => [
            'area_key' => $areaKey,
        ]);
    }

    public function withApiKey(string $plaintext): static
    {
        return $this->state(fn () => [
            'api_key_prefix' => Str::before($plaintext, '.'),
            'api_key_hash' => hash('sha256', $plaintext),
        ]);
    }

    public function disabled(): static
    {
        return $this->state(fn () => [
            'status' => GunshotSensorStatus::Disabled,
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn () => [
            'status' => GunshotSensorStatus::Revoked,
        ]);
    }
}
