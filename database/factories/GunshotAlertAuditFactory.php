<?php

namespace Database\Factories;

use App\Enums\GunshotAlertStatus;
use App\Models\GunshotAlert;
use App\Models\GunshotAlertAudit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GunshotAlertAudit>
 */
class GunshotAlertAuditFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'alert_id' => GunshotAlert::factory(),
            'user_id' => null,
            'from_status' => null,
            'to_status' => GunshotAlertStatus::New,
            'note' => null,
            'created_at' => now()->utc(),
        ];
    }

    public function forAlert(GunshotAlert $alert): static
    {
        return $this->state(fn () => [
            'alert_id' => $alert->getKey(),
        ]);
    }

    public function by(User $user): static
    {
        return $this->state(fn () => [
            'user_id' => $user->getKey(),
        ]);
    }
}
