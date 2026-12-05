<?php

use App\Enums\ThresholdAuditAction;
use App\Enums\UserRole;
use App\Models\PreventionThreshold;
use App\Models\User;

function thresholdUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

function thresholdPayload(array $overrides = []): array
{
    return array_merge([
        'area' => 'Downtown District',
        'window_minutes' => 60,
        'incident_count' => 3,
        'cooldown_minutes' => 30,
        'is_active' => true,
    ], $overrides);
}

test('an administrator can create a threshold and the creation is audited', function () {
    $admin = thresholdUser(UserRole::Administrator);

    $this->actingAs($admin)
        ->post(route('thresholds.store'), thresholdPayload())
        ->assertRedirect(route('thresholds.index'));

    $threshold = PreventionThreshold::query()->firstOrFail();

    expect($threshold->area_key)->toBe('downtown district')
        ->and($threshold->created_by)->toBe($admin->getKey());

    $this->assertDatabaseHas('prevention_threshold_audits', [
        'threshold_id' => $threshold->getKey(),
        'area_key' => 'downtown district',
        'action' => ThresholdAuditAction::Created->value,
        'actor_id' => $admin->getKey(),
    ]);
});

test('a non administrator cannot manage thresholds', function (UserRole $role) {
    $this->actingAs(thresholdUser($role))
        ->post(route('thresholds.store'), thresholdPayload())
        ->assertForbidden();

    expect(PreventionThreshold::query()->count())->toBe(0);
})->with([
    'investigator' => [UserRole::Investigator],
    'police officer' => [UserRole::PoliceOfficer],
    'judge' => [UserRole::Judge],
]);

test('threshold rules reject duplicate areas after normalization', function () {
    $admin = thresholdUser(UserRole::Administrator);
    PreventionThreshold::factory()->forArea('downtown district')->create();

    $this->actingAs($admin)
        ->post(route('thresholds.store'), thresholdPayload(['area' => '  DOWNTOWN   DISTRICT  ']))
        ->assertSessionHasErrors('area_key');

    expect(PreventionThreshold::query()->count())->toBe(1);
});

test('deactivating a threshold records a deactivation audit', function () {
    $admin = thresholdUser(UserRole::Administrator);
    $threshold = PreventionThreshold::factory()->create(['is_active' => true]);

    $this->actingAs($admin)
        ->patch(route('thresholds.update', $threshold), array_merge(thresholdPayload([
            'area' => $threshold->area_key,
            'is_active' => false,
        ])))
        ->assertRedirect(route('thresholds.index'));

    expect($threshold->fresh()->is_active)->toBeFalse();

    $this->assertDatabaseHas('prevention_threshold_audits', [
        'threshold_id' => $threshold->getKey(),
        'action' => ThresholdAuditAction::Deactivated->value,
        'actor_id' => $admin->getKey(),
    ]);
});

test('deleting a threshold preserves a deletion audit', function () {
    $admin = thresholdUser(UserRole::Administrator);
    $threshold = PreventionThreshold::factory()->forArea('downtown district')->create();

    $this->actingAs($admin)
        ->delete(route('thresholds.destroy', $threshold))
        ->assertRedirect(route('thresholds.index'));

    $this->assertModelMissing($threshold);

    $this->assertDatabaseHas('prevention_threshold_audits', [
        'threshold_id' => null,
        'area_key' => 'downtown district',
        'action' => ThresholdAuditAction::Deleted->value,
    ]);
});
