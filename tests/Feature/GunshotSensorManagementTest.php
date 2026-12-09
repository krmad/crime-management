<?php

use App\Enums\GunshotSensorStatus;
use App\Enums\UserRole;
use App\Models\GunshotAlert;
use App\Models\GunshotSensor;
use App\Models\User;

function gunshotSensorAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Administrator]);
}

function gunshotSensorPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Market Square Sensor',
        'area' => '  Downtown   District  ',
        'latitude' => 9.032,
        'longitude' => 38.7469,
    ], $overrides);
}

test('administrators can register a sensor and see the key only once', function () {
    $admin = gunshotSensorAdmin();

    $response = $this->actingAs($admin)->post(route('gunshot-sensors.store'), gunshotSensorPayload());

    $response->assertRedirect(route('gunshot-sensors.index'))
        ->assertSessionHas('gunshot_sensor_api_key');

    $key = (string) session('gunshot_sensor_api_key');
    $sensor = GunshotSensor::query()->firstOrFail();

    expect($key)->not->toBe('')
        ->and($sensor->area_key)->toBe('downtown district')
        ->and($sensor->status)->toBe(GunshotSensorStatus::Active)
        ->and($sensor->verifyApiKey($key))->toBeTrue()
        ->and($sensor->api_key_hash)->not->toBe($key);

    $this->actingAs($admin)->get(route('gunshot-sensors.index'))
        ->assertOk()
        ->assertSee($key)
        ->assertSee(__('Copy this key now. It will not be shown again after you leave this page.'));

    $this->actingAs($admin)->get(route('gunshot-sensors.index'))
        ->assertOk()
        ->assertDontSee($key);
});

test('administrators can update sensor details and disable it', function () {
    $admin = gunshotSensorAdmin();
    $sensor = GunshotSensor::factory()->create();

    $this->actingAs($admin)->patch(route('gunshot-sensors.update', $sensor), gunshotSensorPayload([
        'name' => 'Updated Sensor',
        'area' => 'North Harbor',
        'status' => GunshotSensorStatus::Disabled->value,
    ]))->assertRedirect(route('gunshot-sensors.index'))
        ->assertSessionHas('status', 'gunshot-sensor-updated');

    $sensor->refresh();

    expect($sensor->name)->toBe('Updated Sensor')
        ->and($sensor->area_key)->toBe('north harbor')
        ->and($sensor->status)->toBe(GunshotSensorStatus::Disabled);
});

test('a revoked sensor cannot be reactivated through the edit form', function () {
    $admin = gunshotSensorAdmin();
    $sensor = GunshotSensor::factory()->revoked()->create();

    $this->actingAs($admin)->patch(route('gunshot-sensors.update', $sensor), gunshotSensorPayload([
        'status' => GunshotSensorStatus::Active->value,
    ]))->assertRedirect(route('gunshot-sensors.index'));

    expect($sensor->fresh()->status)->toBe(GunshotSensorStatus::Revoked);
});

test('rotating a key invalidates the previous key and shows the new key once', function () {
    $admin = gunshotSensorAdmin();
    $oldKey = 'oldsensor.old-secret';
    $sensor = GunshotSensor::factory()->withApiKey($oldKey)->create();
    $oldHash = $sensor->api_key_hash;

    $response = $this->actingAs($admin)->patch(route('gunshot-sensors.rotate-key', $sensor));

    $response->assertRedirect(route('gunshot-sensors.index'))
        ->assertSessionHas('status', 'gunshot-sensor-key-rotated')
        ->assertSessionHas('gunshot_sensor_api_key');

    $newKey = (string) session('gunshot_sensor_api_key');
    $sensor->refresh();

    expect($newKey)->not->toBe($oldKey)
        ->and($sensor->api_key_hash)->not->toBe($oldHash)
        ->and($sensor->verifyApiKey($newKey))->toBeTrue()
        ->and($sensor->verifyApiKey($oldKey))->toBeFalse();
});

test('a revoked sensor key cannot be rotated', function () {
    $admin = gunshotSensorAdmin();
    $sensor = GunshotSensor::factory()->revoked()->create();

    $this->actingAs($admin)->patch(route('gunshot-sensors.rotate-key', $sensor))
        ->assertStatus(409);
});

test('revoking a sensor stops it from being active', function () {
    $admin = gunshotSensorAdmin();
    $sensor = GunshotSensor::factory()->create();

    $this->actingAs($admin)->patch(route('gunshot-sensors.revoke', $sensor))
        ->assertRedirect(route('gunshot-sensors.index'))
        ->assertSessionHas('status', 'gunshot-sensor-revoked');

    expect($sensor->fresh()->status)->toBe(GunshotSensorStatus::Revoked);
});

test('sensors without alerts can be deleted but sensors with alerts cannot', function () {
    $admin = gunshotSensorAdmin();
    $deletable = GunshotSensor::factory()->create();
    $protected = GunshotSensor::factory()->create();
    GunshotAlert::factory()->forSensor($protected)->create();

    $this->actingAs($admin)->delete(route('gunshot-sensors.destroy', $deletable))
        ->assertRedirect(route('gunshot-sensors.index'))
        ->assertSessionHas('status', 'gunshot-sensor-deleted');

    $this->assertDatabaseMissing('gunshot_sensors', ['id' => $deletable->getKey()]);

    $this->actingAs($admin)->delete(route('gunshot-sensors.destroy', $protected))
        ->assertRedirect(route('gunshot-sensors.index'))
        ->assertSessionHas('error', 'gunshot-sensor-has-alerts');

    $this->assertDatabaseHas('gunshot_sensors', ['id' => $protected->getKey()]);
});

test('the sensor index shows an offline badge when a heartbeat is stale', function () {
    config(['gunshot.sensor_offline_after_seconds' => 300]);

    $admin = gunshotSensorAdmin();
    GunshotSensor::factory()->create([
        'name' => 'Stale Sensor',
        'last_heartbeat_at' => now()->utc()->subMinutes(10),
    ]);

    $this->actingAs($admin)->get(route('gunshot-sensors.index'))
        ->assertOk()
        ->assertSee(__('Offline'));
});

test('judges cannot access any sensor management endpoint', function () {
    $judge = User::factory()->judge()->create();
    $sensor = GunshotSensor::factory()->create();

    $requests = [
        ['get', route('gunshot-sensors.index')],
        ['get', route('gunshot-sensors.create')],
        ['post', route('gunshot-sensors.store')],
        ['get', route('gunshot-sensors.edit', $sensor)],
        ['patch', route('gunshot-sensors.update', $sensor)],
        ['patch', route('gunshot-sensors.rotate-key', $sensor)],
        ['patch', route('gunshot-sensors.revoke', $sensor)],
        ['delete', route('gunshot-sensors.destroy', $sensor)],
    ];

    foreach ($requests as [$method, $url]) {
        $this->actingAs($judge)->{$method}($url)->assertForbidden();
    }
});

test('investigators and officers cannot manage sensors', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('gunshot-sensors.index'))->assertForbidden();
    $this->actingAs($user)->post(route('gunshot-sensors.store'), gunshotSensorPayload())->assertForbidden();

    expect(GunshotSensor::query()->count())->toBe(0);
})->with([
    'investigator' => [UserRole::Investigator],
    'officer' => [UserRole::PoliceOfficer],
]);
