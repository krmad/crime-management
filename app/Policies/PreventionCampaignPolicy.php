<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\PreventionCampaign;
use App\Models\User;

class PreventionCampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::Administrator,
            UserRole::Investigator,
            UserRole::PoliceOfficer,
        ], true);
    }

    public function view(User $user, PreventionCampaign $campaign): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, PreventionCampaign $campaign): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, PreventionCampaign $campaign): bool
    {
        return $this->viewAny($user);
    }
}
