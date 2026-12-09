<?php

use App\Enums\GunshotAlertStatus;
use App\Enums\UserRole;
use App\Models\GunshotAlert;
use App\Models\User;

function gunshotLifecycleUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('allowed transitions update the alert and record an audit entry', function (
    UserRole $role,
    string $routeName,
    GunshotAlertStatus $from,
    GunshotAlertStatus $to,
) {
    $user = gunshotLifecycleUser($role);
    $alert = GunshotAlert::factory()->create(['status' => $from]);

    $this->actingAs($user)->patch(route($routeName, $alert), [
        'from_status' => $from->value,
        'note' => '  checked the report  ',
    ])->assertRedirect(route('gunshots.show', $alert));

    $alert->refresh();

    expect($alert->status)->toBe($to);

    $this->assertDatabaseHas('gunshot_alert_audits', [
        'alert_id' => $alert->getKey(),
        'user_id' => $user->getKey(),
        'from_status' => $from->value,
        'to_status' => $to->value,
        'note' => 'checked the report',
    ]);
})->with([
    'officer acknowledges' => [UserRole::PoliceOfficer, 'gunshots.acknowledge', GunshotAlertStatus::New, GunshotAlertStatus::Acknowledged],
    'investigator acknowledges' => [UserRole::Investigator, 'gunshots.acknowledge', GunshotAlertStatus::New, GunshotAlertStatus::Acknowledged],
    'administrator acknowledges' => [UserRole::Administrator, 'gunshots.acknowledge', GunshotAlertStatus::New, GunshotAlertStatus::Acknowledged],
    'investigator dispatches' => [UserRole::Investigator, 'gunshots.dispatch', GunshotAlertStatus::Acknowledged, GunshotAlertStatus::Dispatched],
    'administrator dispatches' => [UserRole::Administrator, 'gunshots.dispatch', GunshotAlertStatus::Acknowledged, GunshotAlertStatus::Dispatched],
    'investigator resolves' => [UserRole::Investigator, 'gunshots.resolve', GunshotAlertStatus::Dispatched, GunshotAlertStatus::Resolved],
    'administrator resolves' => [UserRole::Administrator, 'gunshots.resolve', GunshotAlertStatus::Dispatched, GunshotAlertStatus::Resolved],
    'new alert marked false' => [UserRole::Investigator, 'gunshots.false-alarm', GunshotAlertStatus::New, GunshotAlertStatus::FalseAlarm],
    'acknowledged alert marked false' => [UserRole::Investigator, 'gunshots.false-alarm', GunshotAlertStatus::Acknowledged, GunshotAlertStatus::FalseAlarm],
    'dispatched alert marked false' => [UserRole::Administrator, 'gunshots.false-alarm', GunshotAlertStatus::Dispatched, GunshotAlertStatus::FalseAlarm],
]);

test('invalid transitions are rejected with a conflict and leave the alert unchanged', function (
    string $routeName,
    GunshotAlertStatus $from,
) {
    $user = gunshotLifecycleUser(UserRole::Administrator);
    $alert = GunshotAlert::factory()->create(['status' => $from]);

    $this->actingAs($user)->patch(route($routeName, $alert), [
        'from_status' => $from->value,
    ])->assertStatus(409);

    expect($alert->fresh()->status)->toBe($from);
    $this->assertDatabaseCount('gunshot_alert_audits', 0);
})->with([
    'new to dispatched' => ['gunshots.dispatch', GunshotAlertStatus::New],
    'new to resolved' => ['gunshots.resolve', GunshotAlertStatus::New],
    'acknowledged to acknowledged' => ['gunshots.acknowledge', GunshotAlertStatus::Acknowledged],
    'acknowledged to resolved' => ['gunshots.resolve', GunshotAlertStatus::Acknowledged],
    'dispatched to acknowledged' => ['gunshots.acknowledge', GunshotAlertStatus::Dispatched],
    'dispatched to dispatched' => ['gunshots.dispatch', GunshotAlertStatus::Dispatched],
    'resolved to acknowledged' => ['gunshots.acknowledge', GunshotAlertStatus::Resolved],
    'false alarm to dispatched' => ['gunshots.dispatch', GunshotAlertStatus::FalseAlarm],
]);

test('a stale from status is rejected with a conflict', function () {
    $officer = gunshotLifecycleUser(UserRole::PoliceOfficer);
    $investigator = gunshotLifecycleUser(UserRole::Investigator);
    $alert = GunshotAlert::factory()->create(['status' => GunshotAlertStatus::New]);

    $this->actingAs($officer)->patch(route('gunshots.acknowledge', $alert), [
        'from_status' => GunshotAlertStatus::New->value,
    ])->assertRedirect(route('gunshots.show', $alert));

    $this->actingAs($investigator)->patch(route('gunshots.dispatch', $alert), [
        'from_status' => GunshotAlertStatus::New->value,
    ])->assertStatus(409);

    expect($alert->fresh()->status)->toBe(GunshotAlertStatus::Acknowledged);
    $this->assertDatabaseCount('gunshot_alert_audits', 1);
});

test('officers can acknowledge but cannot dispatch, resolve, or mark false alarms', function (string $routeName) {
    $officer = gunshotLifecycleUser(UserRole::PoliceOfficer);
    $alert = GunshotAlert::factory()->create(['status' => GunshotAlertStatus::New]);

    $this->actingAs($officer)->patch(route($routeName, $alert), [
        'from_status' => GunshotAlertStatus::New->value,
    ])->assertForbidden();

    expect($alert->fresh()->status)->toBe(GunshotAlertStatus::New);
    $this->assertDatabaseCount('gunshot_alert_audits', 0);
})->with([
    'dispatch' => ['gunshots.dispatch'],
    'resolve' => ['gunshots.resolve'],
    'false alarm' => ['gunshots.false-alarm'],
]);

test('judges cannot perform any alert action', function (string $routeName) {
    $judge = User::factory()->judge()->create();
    $alert = GunshotAlert::factory()->create(['status' => GunshotAlertStatus::New]);

    $this->actingAs($judge)->patch(route($routeName, $alert), [
        'from_status' => GunshotAlertStatus::New->value,
    ])->assertForbidden();

    expect($alert->fresh()->status)->toBe(GunshotAlertStatus::New);
})->with([
    'acknowledge' => ['gunshots.acknowledge'],
    'dispatch' => ['gunshots.dispatch'],
    'resolve' => ['gunshots.resolve'],
    'false alarm' => ['gunshots.false-alarm'],
]);

test('a full alert lifecycle records every transition in the audit trail', function () {
    $officer = gunshotLifecycleUser(UserRole::PoliceOfficer);
    $investigator = gunshotLifecycleUser(UserRole::Investigator);
    $admin = gunshotLifecycleUser(UserRole::Administrator);
    $alert = GunshotAlert::factory()->create(['status' => GunshotAlertStatus::New]);

    $this->actingAs($officer)->patch(route('gunshots.acknowledge', $alert), [
        'from_status' => GunshotAlertStatus::New->value,
        'note' => 'Acknowledged by patrol.',
    ]);

    $this->actingAs($investigator)->patch(route('gunshots.dispatch', $alert), [
        'from_status' => GunshotAlertStatus::Acknowledged->value,
        'note' => 'Unit dispatched.',
    ]);

    $this->actingAs($admin)->patch(route('gunshots.resolve', $alert), [
        'from_status' => GunshotAlertStatus::Dispatched->value,
        'note' => 'Area cleared.',
    ]);

    $audits = $alert->audits()->orderBy('id')->get();

    expect($audits)->toHaveCount(3)
        ->and($audits[0]->from_status)->toBe(GunshotAlertStatus::New)
        ->and($audits[0]->to_status)->toBe(GunshotAlertStatus::Acknowledged)
        ->and($audits[1]->to_status)->toBe(GunshotAlertStatus::Dispatched)
        ->and($audits[2]->to_status)->toBe(GunshotAlertStatus::Resolved)
        ->and($alert->fresh()->status)->toBe(GunshotAlertStatus::Resolved);
});
