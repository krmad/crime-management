<?php

use App\Enums\UserRole;
use App\Models\GunshotAlert;
use App\Models\GunshotSensor;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

function gunshotPolicyUser(?UserRole $role): User
{
    $user = new User;
    $user->role = $role;

    return $user;
}

test('gunshot gates grant the confirmed role matrix', function (string $ability, ?UserRole $role, bool $expected) {
    expect(Gate::forUser(gunshotPolicyUser($role))->allows($ability))->toBe($expected);
})->with([
    'view alerts administrator' => ['view-gunshot-alerts', UserRole::Administrator, true],
    'view alerts investigator' => ['view-gunshot-alerts', UserRole::Investigator, true],
    'view alerts officer' => ['view-gunshot-alerts', UserRole::PoliceOfficer, true],
    'view alerts judge' => ['view-gunshot-alerts', UserRole::Judge, false],
    'acknowledge alerts officer' => ['acknowledge-gunshot-alerts', UserRole::PoliceOfficer, true],
    'acknowledge alerts judge' => ['acknowledge-gunshot-alerts', UserRole::Judge, false],
    'dispatch alerts investigator' => ['dispatch-gunshot-alerts', UserRole::Investigator, true],
    'dispatch alerts officer' => ['dispatch-gunshot-alerts', UserRole::PoliceOfficer, false],
    'dispatch alerts judge' => ['dispatch-gunshot-alerts', UserRole::Judge, false],
    'manage sensors administrator' => ['manage-gunshot-sensors', UserRole::Administrator, true],
    'manage sensors investigator' => ['manage-gunshot-sensors', UserRole::Investigator, false],
    'manage sensors officer' => ['manage-gunshot-sensors', UserRole::PoliceOfficer, false],
]);

test('gunshot alert policy grants viewing and acknowledging broadly and dispatching narrowly', function (string $ability, UserRole $role, bool $expected) {
    expect(Gate::forUser(gunshotPolicyUser($role))->allows($ability, new GunshotAlert))->toBe($expected);
})->with([
    'view officer' => ['viewAny', UserRole::PoliceOfficer, true],
    'view judge' => ['viewAny', UserRole::Judge, false],
    'acknowledge officer' => ['acknowledge', UserRole::PoliceOfficer, true],
    'acknowledge judge' => ['acknowledge', UserRole::Judge, false],
    'dispatch investigator' => ['dispatch', UserRole::Investigator, true],
    'dispatch officer' => ['dispatch', UserRole::PoliceOfficer, false],
    'resolve investigator' => ['resolve', UserRole::Investigator, true],
    'mark false alarm officer' => ['markFalseAlarm', UserRole::PoliceOfficer, false],
]);

test('gunshot sensor policy is administrator only', function (string $ability, UserRole $role, bool $expected) {
    expect(Gate::forUser(gunshotPolicyUser($role))->allows($ability, new GunshotSensor))->toBe($expected);
})->with([
    'view administrator' => ['viewAny', UserRole::Administrator, true],
    'create administrator' => ['create', UserRole::Administrator, true],
    'rotate administrator' => ['rotateKey', UserRole::Administrator, true],
    'revoke administrator' => ['revoke', UserRole::Administrator, true],
    'view investigator' => ['viewAny', UserRole::Investigator, false],
    'update officer' => ['update', UserRole::PoliceOfficer, false],
    'delete judge' => ['delete', UserRole::Judge, false],
]);
