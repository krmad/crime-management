<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CommunityTip;
use App\Models\User;

class CommunityTipPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::Administrator,
            UserRole::Investigator,
            UserRole::PoliceOfficer,
        ], true);
    }

    public function view(User $user, CommunityTip $tip): bool
    {
        return $this->viewAny($user);
    }

    public function updateStatus(User $user, CommunityTip $tip): bool
    {
        return in_array($user->role, [UserRole::Administrator, UserRole::Investigator], true);
    }
}
