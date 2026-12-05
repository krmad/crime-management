<?php

namespace App\Policies;

use App\Models\GunshotSensor;
use App\Models\User;

class GunshotSensorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage-gunshot-sensors');
    }

    public function view(User $user, GunshotSensor $sensor): bool
    {
        return $user->can('manage-gunshot-sensors');
    }

    public function create(User $user): bool
    {
        return $user->can('manage-gunshot-sensors');
    }

    public function update(User $user, GunshotSensor $sensor): bool
    {
        return $user->can('manage-gunshot-sensors');
    }

    public function delete(User $user, GunshotSensor $sensor): bool
    {
        return $user->can('manage-gunshot-sensors');
    }

    public function rotateKey(User $user, GunshotSensor $sensor): bool
    {
        return $user->can('manage-gunshot-sensors');
    }

    public function revoke(User $user, GunshotSensor $sensor): bool
    {
        return $user->can('manage-gunshot-sensors');
    }
}
