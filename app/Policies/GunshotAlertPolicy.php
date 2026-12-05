<?php

namespace App\Policies;

use App\Models\GunshotAlert;
use App\Models\User;

class GunshotAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view-gunshot-alerts');
    }

    public function view(User $user, GunshotAlert $alert): bool
    {
        return $this->viewAny($user);
    }

    public function acknowledge(User $user, GunshotAlert $alert): bool
    {
        return $user->can('acknowledge-gunshot-alerts');
    }

    public function dispatch(User $user, GunshotAlert $alert): bool
    {
        return $user->can('dispatch-gunshot-alerts');
    }

    public function resolve(User $user, GunshotAlert $alert): bool
    {
        return $user->can('dispatch-gunshot-alerts');
    }

    public function markFalseAlarm(User $user, GunshotAlert $alert): bool
    {
        return $user->can('dispatch-gunshot-alerts');
    }
}
