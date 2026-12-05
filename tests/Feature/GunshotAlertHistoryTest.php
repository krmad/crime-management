<?php

use App\Enums\GunshotAlertStatus;
use App\Enums\UserRole;
use App\Models\GunshotAlert;
use App\Models\GunshotSensor;
use App\Models\User;
use Illuminate\Support\Carbon;

function gunshotHistoryAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Administrator]);
}

function gunshotHistoryAlert(
    GunshotSensor $sensor,
    GunshotAlertStatus $status,
    string $localDate,
    float $confidence = 0.8,
): GunshotAlert {
    return GunshotAlert::factory()->forSensor($sensor)->create([
        'status' => $status,
        'confidence' => $confidence,
        'low_confidence' => $confidence < (float) config('gunshot.minimum_confidence'),
        'detected_at' => Carbon::parse($localDate, config('app.timezone'))->utc(),
    ]);
}

test('history calculates the false-positive rate from terminal outcomes', function () {
    $admin = gunshotHistoryAdmin();
    $sensor = GunshotSensor::factory()->create();

    gunshotHistoryAlert($sensor, GunshotAlertStatus::Resolved, '2026-01-10 10:00');
    gunshotHistoryAlert($sensor, GunshotAlertStatus::Resolved, '2026-01-11 10:00');
    gunshotHistoryAlert($sensor, GunshotAlertStatus::Resolved, '2026-01-12 10:00');
    gunshotHistoryAlert($sensor, GunshotAlertStatus::FalseAlarm, '2026-01-13 10:00');
    gunshotHistoryAlert($sensor, GunshotAlertStatus::New, '2026-01-14 10:00');

    $response = $this->actingAs($admin)->get(route('gunshots.history'));

    $response->assertOk();

    expect($response->viewData('falsePositiveRate'))->toBe(25.0)
        ->and($response->viewData('falseAlarmCount'))->toBe(1)
        ->and($response->viewData('resolvedCount'))->toBe(3)
        ->and($response->viewData('totalCount'))->toBe(5);
});

test('history shows an empty rate when there are no terminal outcomes', function () {
    $admin = gunshotHistoryAdmin();
    gunshotHistoryAlert(GunshotSensor::factory()->create(), GunshotAlertStatus::New, '2026-01-10 10:00');

    $response = $this->actingAs($admin)->get(route('gunshots.history'));

    $response->assertOk();

    expect($response->viewData('falsePositiveRate'))->toBeNull()
        ->and($response->viewData('falseAlarmCount'))->toBe(0)
        ->and($response->viewData('resolvedCount'))->toBe(0)
        ->and($response->viewData('totalCount'))->toBe(1);
});

test('history filters by date, sensor, area, status, and confidence', function () {
    $admin = gunshotHistoryAdmin();
    $downtown = GunshotSensor::factory()->forArea('downtown district')->create(['name' => 'Downtown Sensor']);
    $harbor = GunshotSensor::factory()->forArea('north harbor')->create(['name' => 'Harbor Sensor']);

    $first = gunshotHistoryAlert($downtown, GunshotAlertStatus::Resolved, '2026-01-15 10:00', 0.8);
    $second = gunshotHistoryAlert($harbor, GunshotAlertStatus::New, '2026-01-20 10:00', 0.4);

    $cases = [
        'date range' => [['from' => '2026-01-15', 'to' => '2026-01-15'], [$first->getKey()]],
        'sensor' => [['sensor_id' => $harbor->getKey()], [$second->getKey()]],
        'normalized area' => [['area' => ' NORTH   HARBOR '], [$second->getKey()]],
        'status' => [['status' => GunshotAlertStatus::Resolved->value], [$first->getKey()]],
        'minimum confidence' => [['confidence' => 0.75], [$first->getKey()]],
    ];

    foreach ($cases as $label => [$filters, $expectedIds]) {
        $response = $this->actingAs($admin)->get(route('gunshots.history', $filters));

        $response->assertOk();

        $ids = collect($response->viewData('alerts')->items())->pluck('id')->all();

        expect($ids)->toBe($expectedIds, "Filter case failed: {$label}");
    }
});

test('history rejects an inverted date range', function () {
    $admin = gunshotHistoryAdmin();

    $this->actingAs($admin)->get(route('gunshots.history', [
        'from' => '2026-01-20',
        'to' => '2026-01-10',
    ]))->assertSessionHasErrors('to');
});

test('judges cannot view alert history', function () {
    $judge = User::factory()->judge()->create();

    $this->actingAs($judge)->get(route('gunshots.history'))->assertForbidden();
});
