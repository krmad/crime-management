<?php

use App\Enums\UserRole;
use App\Models\PreventionThresholdAlert;
use App\Models\User;

function alertUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('guests cannot view threshold alerts', function () {
    $this->get(route('threshold-alerts.index'))->assertRedirect(route('login'));
});

test('an investigator can acknowledge a threshold alert', function () {
    $investigator = alertUser(UserRole::Investigator);
    $alert = PreventionThresholdAlert::factory()->create();

    $this->actingAs($investigator)
        ->patch(route('threshold-alerts.update', $alert))
        ->assertRedirect(route('threshold-alerts.index'));

    expect($alert->fresh()->acknowledged_at)->not->toBeNull()
        ->and($alert->fresh()->acknowledged_by)->toBe($investigator->getKey());
});

test('a police officer cannot acknowledge a threshold alert', function () {
    $alert = PreventionThresholdAlert::factory()->create();

    $this->actingAs(alertUser(UserRole::PoliceOfficer))
        ->patch(route('threshold-alerts.update', $alert))
        ->assertForbidden();

    expect($alert->fresh()->acknowledged_at)->toBeNull();
});

test('a judge cannot view threshold alerts', function () {
    $this->actingAs(alertUser(UserRole::Judge))
        ->get(route('threshold-alerts.index'))
        ->assertForbidden();
});
