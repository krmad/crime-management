<?php

namespace Database\Factories;

use App\Enums\TipStatus;
use App\Models\CommunityTip;
use App\Models\CommunityTipStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommunityTipStatusHistory>
 */
class CommunityTipStatusHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tip_id' => CommunityTip::factory(),
            'previous_status' => TipStatus::New,
            'new_status' => TipStatus::Reviewing,
            'actor_id' => null,
            'note' => null,
            'occurred_at' => now(),
        ];
    }

    public function forTip(CommunityTip $tip): static
    {
        return $this->state(fn () => [
            'tip_id' => $tip->getKey(),
        ]);
    }

    public function withActor(User $actor): static
    {
        return $this->state(fn () => [
            'actor_id' => $actor->getKey(),
        ]);
    }
}
