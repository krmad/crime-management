<?php

use App\Enums\UserRole;
use App\Models\CommunityTip;
use App\Models\PreventionCampaign;
use App\Models\PreventionThreshold;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

function preventionPolicyUser(?UserRole $role): User
{
    $user = new User;
    $user->role = $role;

    return $user;
}

test('prevention gates grant the confirmed role matrix', function (string $ability, ?UserRole $role, bool $expected) {
    expect(Gate::forUser(preventionPolicyUser($role))->allows($ability))->toBe($expected);
})->with([
    'view-prevention administrator' => ['view-prevention', UserRole::Administrator, true],
    'view-prevention investigator' => ['view-prevention', UserRole::Investigator, true],
    'view-prevention officer' => ['view-prevention', UserRole::PoliceOfficer, true],
    'view-prevention judge' => ['view-prevention', UserRole::Judge, false],
    'manage-campaigns officer' => ['manage-campaigns', UserRole::PoliceOfficer, true],
    'manage-campaigns judge' => ['manage-campaigns', UserRole::Judge, false],
    'manage-tips investigator' => ['manage-tips', UserRole::Investigator, true],
    'manage-tips officer' => ['manage-tips', UserRole::PoliceOfficer, false],
    'manage-thresholds administrator' => ['manage-thresholds', UserRole::Administrator, true],
    'manage-thresholds investigator' => ['manage-thresholds', UserRole::Investigator, false],
    'acknowledge-threshold-alerts investigator' => ['acknowledge-threshold-alerts', UserRole::Investigator, true],
    'acknowledge-threshold-alerts officer' => ['acknowledge-threshold-alerts', UserRole::PoliceOfficer, false],
]);

test('community tip policy grants viewing broadly and status changes narrowly', function (string $ability, ?UserRole $role, bool $expected) {
    expect(Gate::forUser(preventionPolicyUser($role))->allows($ability, new CommunityTip))->toBe($expected);
})->with([
    'view administrator' => ['viewAny', UserRole::Administrator, true],
    'view investigator' => ['viewAny', UserRole::Investigator, true],
    'view officer' => ['viewAny', UserRole::PoliceOfficer, true],
    'view judge' => ['viewAny', UserRole::Judge, false],
    'status administrator' => ['updateStatus', UserRole::Administrator, true],
    'status investigator' => ['updateStatus', UserRole::Investigator, true],
    'status officer' => ['updateStatus', UserRole::PoliceOfficer, false],
]);

test('campaign policy grants field staff and refuses judges', function (string $ability, ?UserRole $role, bool $expected) {
    expect(Gate::forUser(preventionPolicyUser($role))->allows($ability, new PreventionCampaign))->toBe($expected);
})->with([
    'view officer' => ['viewAny', UserRole::PoliceOfficer, true],
    'create officer' => ['create', UserRole::PoliceOfficer, true],
    'update officer' => ['update', UserRole::PoliceOfficer, true],
    'delete officer' => ['delete', UserRole::PoliceOfficer, true],
    'view judge' => ['viewAny', UserRole::Judge, false],
    'create judge' => ['create', UserRole::Judge, false],
]);

test('threshold policy grants administrators only', function (string $ability, ?UserRole $role, bool $expected) {
    expect(Gate::forUser(preventionPolicyUser($role))->allows($ability, new PreventionThreshold))->toBe($expected);
})->with([
    'view administrator' => ['viewAny', UserRole::Administrator, true],
    'create administrator' => ['create', UserRole::Administrator, true],
    'update administrator' => ['update', UserRole::Administrator, true],
    'delete administrator' => ['delete', UserRole::Administrator, true],
    'view investigator' => ['viewAny', UserRole::Investigator, false],
    'update officer' => ['update', UserRole::PoliceOfficer, false],
]);
