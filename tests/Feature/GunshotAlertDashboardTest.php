<?php

use App\Enums\GunshotAlertStatus;
use App\Enums\GunshotSensorStatus;
use App\Enums\UserRole;
use App\Models\GunshotAlert;
use App\Models\User;

function gunshotDashboardUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('administrators can send a test alert through the ingestion pipeline', function () {
    $admin = gunshotDashboardUser(UserRole::Administrator);

    $response = $this->actingAs($admin)->post(route('gunshots.test-alert'));

    $alert = GunshotAlert::query()->firstOrFail();

    $response->assertRedirect(route('gunshots.show', $alert))
        ->assertSessionHas('status', 'gunshot-test-alert-sent');

    expect($alert->is_test)->toBeTrue()
        ->and($alert->status)->toBe(GunshotAlertStatus::New)
        ->and($alert->is_primary)->toBeTrue()
        ->and($alert->low_confidence)->toBeFalse()
        ->and((float) $alert->confidence)->toBe(0.99)
        ->and($alert->sensor->name)->toBe('Demo sensor')
        ->and($alert->sensor->status)->toBe(GunshotSensorStatus::Active)
        ->and($alert->sensor->last_heartbeat_at)->not->toBeNull();
});

test('only administrators can send a test alert', function (UserRole $role) {
    $user = gunshotDashboardUser($role);

    $this->actingAs($user)->post(route('gunshots.test-alert'))->assertForbidden();

    expect(GunshotAlert::query()->count())->toBe(0);
})->with([
    'investigator' => [UserRole::Investigator],
    'officer' => [UserRole::PoliceOfficer],
    'judge' => [UserRole::Judge],
]);

test('the dashboard shows only active primary high-confidence alerts', function () {
    $admin = gunshotDashboardUser(UserRole::Administrator);
    $visible = GunshotAlert::factory()->create([
        'status' => GunshotAlertStatus::New,
        'is_primary' => true,
        'low_confidence' => false,
    ]);
    $lowConfidence = GunshotAlert::factory()->lowConfidence()->create([
        'is_primary' => true,
    ]);
    $duplicate = GunshotAlert::factory()->create([
        'is_primary' => false,
    ]);
    $resolved = GunshotAlert::factory()->create([
        'status' => GunshotAlertStatus::Resolved,
        'is_primary' => true,
    ]);

    $response = $this->actingAs($admin)->get(route('gunshots.index'));

    $response->assertOk()
        ->assertSee($visible->sensor->name)
        ->assertDontSee($lowConfidence->sensor->name)
        ->assertDontSee($duplicate->sensor->name)
        ->assertDontSee($resolved->sensor->name);
});

test('officers only see acknowledge actions on a new alert', function () {
    $officer = gunshotDashboardUser(UserRole::PoliceOfficer);
    $alert = GunshotAlert::factory()->create(['status' => GunshotAlertStatus::New]);

    $this->actingAs($officer)->get(route('gunshots.show', $alert))
        ->assertOk()
        ->assertSee(__('Acknowledge'))
        ->assertDontSee(__('Dispatch'))
        ->assertDontSee(__('Mark false alarm'));
});

test('investigators see dispatch and false alarm actions on an acknowledged alert', function () {
    $investigator = gunshotDashboardUser(UserRole::Investigator);
    $alert = GunshotAlert::factory()->create(['status' => GunshotAlertStatus::Acknowledged]);

    $this->actingAs($investigator)->get(route('gunshots.show', $alert))
        ->assertOk()
        ->assertSee(__('Dispatch'))
        ->assertSee(__('Mark false alarm'))
        ->assertDontSee(route('gunshots.acknowledge', $alert), false)
        ->assertDontSee(__('Resolve'));
});

test('the gunshot nav item shows the unacknowledged alert count', function () {
    $admin = gunshotDashboardUser(UserRole::Administrator);
    GunshotAlert::factory()->count(2)->create([
        'status' => GunshotAlertStatus::New,
        'is_primary' => true,
        'low_confidence' => false,
    ]);

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertOk()
        ->assertSee(__('Gunshot Alerts'))
        ->assertSee('2');
});
