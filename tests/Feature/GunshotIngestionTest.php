<?php

use App\Enums\GunshotAlertStatus;
use App\Models\GunshotAlert;
use App\Models\GunshotSensor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

function gunshotSensorWithKey(string $key): GunshotSensor
{
    return GunshotSensor::factory()->withApiKey($key)->create();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function gunshotPayload(array $overrides = []): array
{
    return array_merge([
        'detected_at' => now()->utc()->subSeconds(5)->toIso8601String(),
        'latitude' => 9.0300000,
        'longitude' => 38.7400000,
        'confidence' => 0.900,
        'audio_url' => 'https://example.com/audio/detection.wav',
    ], $overrides);
}

test('a sensor can ingest a gunshot detection', function () {
    $key = 'sensor01.correct-secret';
    $sensor = gunshotSensorWithKey($key);
    $detectedAt = now()->utc()->subSeconds(5)->toIso8601String();

    $this->postJson('/api/v1/gunshots', gunshotPayload(['detected_at' => $detectedAt]), [
        'X-Sensor-Key' => $key,
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', GunshotAlertStatus::New->value)
        ->assertJsonPath('data.sensor_id', $sensor->getKey())
        ->assertJsonPath('data.low_confidence', false)
        ->assertJsonPath('data.is_primary', true);

    $alert = GunshotAlert::query()->firstOrFail();

    expect($alert->sensor_id)->toBe($sensor->getKey())
        ->and($alert->status)->toBe(GunshotAlertStatus::New)
        ->and($alert->dedup_group_id)->not->toBeNull()
        ->and($alert->low_confidence)->toBeFalse()
        ->and($alert->detected_at->format('Y-m-d H:i:s'))
        ->toBe(Carbon::parse($detectedAt)->utc()->format('Y-m-d H:i:s'));

    $this->assertDatabaseHas('gunshot_alert_audits', [
        'alert_id' => $alert->getKey(),
        'user_id' => null,
        'from_status' => null,
        'to_status' => GunshotAlertStatus::New->value,
        'note' => 'Ingested from sensor.',
    ]);

    expect($sensor->fresh()->last_heartbeat_at)->not->toBeNull()
        ->and($sensor->fresh()->last_heartbeat_at->greaterThanOrEqualTo(now()->utc()->subMinute()))->toBeTrue();
});

test('ingestion requires a sensor api key', function () {
    gunshotSensorWithKey('sensor02.correct-secret');

    $this->postJson('/api/v1/gunshots', gunshotPayload())
        ->assertUnauthorized();

    expect(GunshotAlert::query()->count())->toBe(0);
});

test('ingestion rejects invalid sensor api keys', function (string $key) {
    gunshotSensorWithKey('sensor03.correct-secret');

    $this->postJson('/api/v1/gunshots', gunshotPayload(), ['X-Sensor-Key' => $key])
        ->assertUnauthorized();

    expect(GunshotAlert::query()->count())->toBe(0);
})->with([
    'unknown prefix' => ['unknown.secret'],
    'wrong secret' => ['sensor03.wrong-secret'],
    'missing separator' => ['sensor03correct-secret'],
]);

test('ingestion rejects inactive sensors', function (string $state) {
    $key = 'sensor04.correct-secret';
    $sensor = gunshotSensorWithKey($key);
    $sensor->{$state}();

    $this->postJson('/api/v1/gunshots', gunshotPayload(), ['X-Sensor-Key' => $key])
        ->assertForbidden();

    expect(GunshotAlert::query()->count())->toBe(0);
})->with([
    'disabled' => ['disable'],
    'revoked' => ['revoke'],
]);

test('ingestion rejects detections outside the allowed time window', function (array $overrides) {
    $key = 'sensor05.correct-secret';
    gunshotSensorWithKey($key);

    $this->postJson('/api/v1/gunshots', gunshotPayload($overrides), ['X-Sensor-Key' => $key])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('detected_at');

    expect(GunshotAlert::query()->count())->toBe(0);
})->with([
    'future detection' => [['detected_at' => now()->utc()->addMinute()->toIso8601String()]],
    'stale detection' => [['detected_at' => now()->utc()->subSeconds(301)->toIso8601String()]],
]);

test('ingestion validates required fields and ranges', function () {
    $key = 'sensor06.correct-secret';
    gunshotSensorWithKey($key);

    $this->postJson('/api/v1/gunshots', [], ['X-Sensor-Key' => $key])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['detected_at', 'latitude', 'longitude', 'confidence']);

    $this->postJson('/api/v1/gunshots', gunshotPayload([
        'latitude' => 91,
        'longitude' => -181,
        'confidence' => 1.5,
        'audio_url' => 'http://insecure.example.com/audio.wav',
    ]), ['X-Sensor-Key' => $key])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['latitude', 'longitude', 'confidence', 'audio_url']);

    expect(GunshotAlert::query()->count())->toBe(0);
});

test('ingestion is rate limited per sensor', function () {
    Cache::flush();
    config(['gunshot.rate_limit_per_minute' => 1]);

    $key = 'sensor07.correct-secret';
    gunshotSensorWithKey($key);

    $this->postJson('/api/v1/gunshots', gunshotPayload(), ['X-Sensor-Key' => $key])
        ->assertCreated();

    $this->postJson('/api/v1/gunshots', gunshotPayload(), ['X-Sensor-Key' => $key])
        ->assertStatus(429);
});

test('nearby detections from different sensors merge into one group', function () {
    $keyA = 'sensor08a.correct-secret';
    $keyB = 'sensor08b.correct-secret';
    gunshotSensorWithKey($keyA);
    gunshotSensorWithKey($keyB);

    $detectedAt = now()->utc()->subSeconds(10)->toIso8601String();

    $this->postJson('/api/v1/gunshots', gunshotPayload([
        'detected_at' => $detectedAt,
        'latitude' => 9.0300000,
        'longitude' => 38.7400000,
        'confidence' => 0.600,
    ]), ['X-Sensor-Key' => $keyA])->assertCreated();

    $this->postJson('/api/v1/gunshots', gunshotPayload([
        'detected_at' => $detectedAt,
        'latitude' => 9.0301000,
        'longitude' => 38.7401000,
        'confidence' => 0.950,
    ]), ['X-Sensor-Key' => $keyB])->assertCreated();

    $alerts = GunshotAlert::query()->get();

    expect($alerts)->toHaveCount(2)
        ->and($alerts->pluck('dedup_group_id')->unique()->count())->toBe(1)
        ->and($alerts->where('is_primary', true)->count())->toBe(1);

    $primary = $alerts->firstWhere('is_primary', true);

    expect($primary)->not->toBeNull()
        ->and((float) $primary->confidence)->toBe(0.95);
});

test('distant detections remain in separate groups', function () {
    $keyA = 'sensor09a.correct-secret';
    $keyB = 'sensor09b.correct-secret';
    gunshotSensorWithKey($keyA);
    gunshotSensorWithKey($keyB);

    $detectedAt = now()->utc()->subSeconds(10)->toIso8601String();

    $this->postJson('/api/v1/gunshots', gunshotPayload([
        'detected_at' => $detectedAt,
        'latitude' => 9.0300000,
        'longitude' => 38.7400000,
    ]), ['X-Sensor-Key' => $keyA])->assertCreated();

    $this->postJson('/api/v1/gunshots', gunshotPayload([
        'detected_at' => $detectedAt,
        'latitude' => 9.2000000,
        'longitude' => 38.7400000,
    ]), ['X-Sensor-Key' => $keyB])->assertCreated();

    $alerts = GunshotAlert::query()->get();

    expect($alerts)->toHaveCount(2)
        ->and($alerts->pluck('dedup_group_id')->unique()->count())->toBe(2)
        ->and($alerts->where('is_primary', true)->count())->toBe(2);
});

test('low confidence detections are flagged but still stored', function () {
    $key = 'sensor10.correct-secret';
    gunshotSensorWithKey($key);

    $this->postJson('/api/v1/gunshots', gunshotPayload(['confidence' => 0.200]), ['X-Sensor-Key' => $key])
        ->assertCreated()
        ->assertJsonPath('data.low_confidence', true);

    expect(GunshotAlert::query()->firstOrFail()->low_confidence)->toBeTrue();
});

test('sensor api keys are stored only as a hash', function () {
    $key = 'hashed01.top-secret-value';
    $sensor = gunshotSensorWithKey($key);

    expect($sensor->api_key_prefix)->toBe('hashed01')
        ->and($sensor->api_key_hash)->toBe(hash('sha256', $key))
        ->and($sensor->api_key_hash)->not->toBe($key)
        ->and($sensor->toArray())->not->toHaveKey('api_key_hash');
});

test('rotating a sensor key invalidates the previous key', function () {
    $key = 'rotate01.old-secret';
    $sensor = gunshotSensorWithKey($key);

    $newKey = $sensor->rotateApiKey();

    expect($newKey)->not->toBe($key)
        ->and($sensor->fresh()->api_key_prefix)->toBe(Str::before($newKey, '.'))
        ->and($sensor->fresh()->verifyApiKey($newKey))->toBeTrue();

    $this->postJson('/api/v1/gunshots', gunshotPayload(), ['X-Sensor-Key' => $key])
        ->assertUnauthorized();

    $this->postJson('/api/v1/gunshots', gunshotPayload(), ['X-Sensor-Key' => $newKey])
        ->assertCreated();
});
