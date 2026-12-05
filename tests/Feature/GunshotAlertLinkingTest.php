<?php

use App\Enums\CaseStatus;
use App\Enums\GunshotAlertStatus;
use App\Enums\UserRole;
use App\Models\CrimeCase;
use App\Models\GunshotAlert;
use App\Models\GunshotSensor;
use App\Models\User;
use Illuminate\Support\Carbon;

function gunshotLinkingUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('an officer can create a case from an alert with prefilled incident details', function () {
    $officer = gunshotLinkingUser(UserRole::PoliceOfficer);
    $sensor = GunshotSensor::factory()->forArea('market square')->create([
        'name' => 'Market Sensor',
    ]);
    $detectedAt = Carbon::parse('2026-01-15 10:30', config('app.timezone'));
    $alert = GunshotAlert::factory()->forSensor($sensor)->create([
        'detected_at' => $detectedAt->copy()->utc(),
        'latitude' => 9.0123456,
        'longitude' => 38.7654321,
        'confidence' => 0.875,
        'status' => GunshotAlertStatus::Acknowledged,
    ]);

    $this->actingAs($officer)->post(route('gunshots.create-case', $alert))
        ->assertRedirect(route('gunshots.show', $alert))
        ->assertSessionHas('status', 'gunshot-alert-case-created');

    $alert->refresh();
    $case = $alert->linkedCase;

    expect($case)->not->toBeNull()
        ->and($case->title)->toContain('Market Sensor')
        ->and($case->crime_type)->toBe('Gunshot')
        ->and($case->location)->toBe('Market Square')
        ->and($case->area_key)->toBe('market square')
        ->and((float) $case->latitude)->toBe(9.0123456)
        ->and((float) $case->longitude)->toBe(38.7654321)
        ->and($case->incident_date->format('Y-m-d H:i'))->toBe('2026-01-15 10:30')
        ->and($case->created_by)->toBe($officer->getKey())
        ->and($case->status)->toBe(CaseStatus::Open)
        ->and($case->description)->toContain('0.875');

    $this->assertDatabaseHas('gunshot_alert_audits', [
        'alert_id' => $alert->getKey(),
        'user_id' => $officer->getKey(),
        'note' => 'Created case #'.$case->getKey().' from alert.',
    ]);
});

test('an officer can link an existing visible case', function () {
    $officer = gunshotLinkingUser(UserRole::PoliceOfficer);
    $case = CrimeCase::factory()->withCreator($officer)->create();
    $alert = GunshotAlert::factory()->create();

    $this->actingAs($officer)->post(route('gunshots.link-case', $alert), [
        'case_id' => $case->getKey(),
    ])->assertRedirect(route('gunshots.show', $alert))
        ->assertSessionHas('status', 'gunshot-alert-case-linked');

    expect($alert->fresh()->linked_case_id)->toBe($case->getKey());

    $this->assertDatabaseHas('gunshot_alert_audits', [
        'alert_id' => $alert->getKey(),
        'user_id' => $officer->getKey(),
        'note' => 'Linked to case #'.$case->getKey().' — '.$case->title,
    ]);
});

test('a case outside the user visibility cannot be linked', function () {
    $officer = gunshotLinkingUser(UserRole::PoliceOfficer);
    $otherOfficer = gunshotLinkingUser(UserRole::PoliceOfficer);
    $hiddenCase = CrimeCase::factory()->withCreator($otherOfficer)->create();
    $alert = GunshotAlert::factory()->create();

    $this->actingAs($officer)->post(route('gunshots.link-case', $alert), [
        'case_id' => $hiddenCase->getKey(),
    ])->assertForbidden();

    expect($alert->fresh()->linked_case_id)->toBeNull();
    $this->assertDatabaseCount('gunshot_alert_audits', 0);
});

test('an alert cannot be linked twice', function () {
    $officer = gunshotLinkingUser(UserRole::PoliceOfficer);
    $firstCase = CrimeCase::factory()->withCreator($officer)->create();
    $secondCase = CrimeCase::factory()->withCreator($officer)->create();
    $alert = GunshotAlert::factory()->create();

    $this->actingAs($officer)->post(route('gunshots.link-case', $alert), [
        'case_id' => $firstCase->getKey(),
    ])->assertRedirect();

    $this->actingAs($officer)->post(route('gunshots.link-case', $alert), [
        'case_id' => $secondCase->getKey(),
    ])->assertStatus(409);

    expect($alert->fresh()->linked_case_id)->toBe($firstCase->getKey());
    $this->assertDatabaseCount('gunshot_alert_audits', 1);
});

test('investigators cannot create cases from alerts', function () {
    $investigator = gunshotLinkingUser(UserRole::Investigator);
    $alert = GunshotAlert::factory()->create();

    $this->actingAs($investigator)->post(route('gunshots.create-case', $alert))
        ->assertForbidden();

    expect($alert->fresh()->linked_case_id)->toBeNull();
});

test('judges cannot link or create cases from alerts', function (string $routeName) {
    $judge = User::factory()->judge()->create();
    $alert = GunshotAlert::factory()->create();

    $this->actingAs($judge)->post(route($routeName, $alert), [
        'case_id' => CrimeCase::factory()->create()->getKey(),
    ])->assertForbidden();
})->with([
    'link case' => ['gunshots.link-case'],
    'create case' => ['gunshots.create-case'],
]);

test('judges cannot view gunshot alerts', function () {
    $judge = User::factory()->judge()->create();
    $alert = GunshotAlert::factory()->create();

    $this->actingAs($judge)->get(route('gunshots.show', $alert))->assertForbidden();
    $this->actingAs($judge)->get(route('gunshots.index'))->assertForbidden();
});
