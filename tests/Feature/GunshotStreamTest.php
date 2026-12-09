<?php

use App\Enums\UserRole;
use App\Models\GunshotAlert;
use App\Models\User;
use App\Support\GunshotStreamLeases;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

beforeEach(function () {
    Cache::flush();

    config([
        'gunshot.stream_lifetime_seconds' => 1,
        'gunshot.stream_poll_seconds' => 1,
        'gunshot.stream_heartbeat_seconds' => 60,
        'gunshot.stream_role_check_seconds' => 60,
        'gunshot.stream_max_per_user' => 2,
        'gunshot.stream_lease_ttl_seconds' => 30,
        'gunshot.stream_lease_refresh_seconds' => 10,
    ]);
});

function gunshotStreamUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('guests are redirected away from the alert stream', function () {
    $this->get(route('gunshots.stream'))->assertRedirect(route('login'));
});

test('judges cannot open the alert stream', function () {
    $judge = User::factory()->judge()->create();

    $this->actingAs($judge)->get(route('gunshots.stream'))->assertForbidden();
});

test('alert roles can open the event stream', function (UserRole $role) {
    $user = gunshotStreamUser($role);

    $response = $this->actingAs($user)->get(route('gunshots.stream'));

    $response->assertOk()
        ->assertHeader('X-Accel-Buffering', 'no')
        ->assertHeader('Cache-Control', 'no-cache, no-store, private');

    expect($response->headers->get('Content-Type'))->toContain('text/event-stream');
})->with([
    'administrator' => [UserRole::Administrator],
    'investigator' => [UserRole::Investigator],
    'officer' => [UserRole::PoliceOfficer],
]);

test('last event id replay only includes primary high-confidence alerts', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);

    GunshotAlert::factory()->create();
    GunshotAlert::factory()->lowConfidence()->create();
    GunshotAlert::factory()->create(['is_primary' => false]);
    $target = GunshotAlert::factory()->create([
        'is_primary' => true,
        'low_confidence' => false,
    ]);

    $response = $this->actingAs($officer)->get(route('gunshots.stream'), [
        'Last-Event-ID' => '1',
    ]);

    $response->assertOk();

    $content = $response->streamedContent();

    expect($content)->toContain(': connected')
        ->toContain('id: '.$target->getKey())
        ->not->toContain('id: 2')
        ->not->toContain('id: 3');
});

test('the stream enforces the per-user concurrent stream cap', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $leases = app(GunshotStreamLeases::class);

    expect($leases->acquire($officer->id, 2, 30))->not->toBeNull();
    expect($leases->acquire($officer->id, 2, 30))->not->toBeNull();

    $this->actingAs($officer)->get(route('gunshots.stream'))->assertStatus(429);

    expect($leases->activeCount($officer->id))->toBe(2);
});

test('the stream releases its lease when the stream ends normally', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $leases = app(GunshotStreamLeases::class);

    $response = $this->actingAs($officer)->get(route('gunshots.stream'));

    $response->assertOk();
    $response->streamedContent();

    expect($leases->activeCount($officer->id))->toBe(0);
});

test('expired stream leases are pruned and do not block new streams', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $leases = app(GunshotStreamLeases::class);

    Cache::put("gunshot-streams:{$officer->id}:leases", [
        (string) Str::uuid() => now()->subSecond()->getTimestamp(),
        (string) Str::uuid() => now()->subSeconds(5)->getTimestamp(),
    ], now()->addMinute());

    $response = $this->actingAs($officer)->get(route('gunshots.stream'));

    $response->assertOk();
    $response->streamedContent();

    expect($leases->activeCount($officer->id))->toBe(0);
});

test('a refreshed lease remains active beyond sixty seconds', function () {
    config(['gunshot.stream_lifetime_seconds' => 0]);

    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $leases = app(GunshotStreamLeases::class);

    $leaseId = $leases->acquire($officer->id, 1, 30);

    expect($leaseId)->not->toBeNull();

    $this->travel(20)->seconds();
    expect($leases->refresh($officer->id, (string) $leaseId, 30))->toBeTrue();

    $this->travel(20)->seconds();
    expect($leases->refresh($officer->id, (string) $leaseId, 30))->toBeTrue();

    $this->travel(25)->seconds();

    expect($leases->refresh($officer->id, (string) $leaseId, 30))->toBeTrue()
        ->and($leases->activeCount($officer->id))->toBe(1)
        ->and($leases->acquire($officer->id, 1, 30))->toBeNull();

    $leases->release($officer->id, (string) $leaseId);

    expect($leases->activeCount($officer->id))->toBe(0);
});

test('an active stream refreshes its lease before ttl expiry', function () {
    config([
        'gunshot.stream_lifetime_seconds' => 3,
        'gunshot.stream_poll_seconds' => 1,
        'gunshot.stream_heartbeat_seconds' => 60,
        'gunshot.stream_role_check_seconds' => 60,
        'gunshot.stream_lease_ttl_seconds' => 2,
        'gunshot.stream_lease_refresh_seconds' => 1,
    ]);

    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $leases = app(GunshotStreamLeases::class);

    $response = $this->actingAs($officer)->get(route('gunshots.stream'));

    $response->assertOk();
    $content = $response->streamedContent();

    expect($content)->toContain(': connected');
    expect($leases->activeCount($officer->id))->toBe(0);
});

test('a stale abandoned lease expires and is pruned after the lease ttl', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $leases = app(GunshotStreamLeases::class);

    $leaseId = $leases->acquire($officer->id, 2, 5);

    expect($leaseId)->not->toBeNull();
    expect($leases->activeCount($officer->id))->toBe(1);

    $this->travel(6)->seconds();

    expect($leases->activeCount($officer->id))->toBe(0);
    expect($leases->acquire($officer->id, 1, 5))->not->toBeNull();
});

test('concurrent lease acquisition never exceeds the configured per-user limit', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $leases = app(GunshotStreamLeases::class);

    $first = $leases->acquire($officer->id, 2, 30);
    $second = $leases->acquire($officer->id, 2, 30);
    $third = $leases->acquire($officer->id, 2, 30);

    expect($first)->not->toBeNull()
        ->and($second)->not->toBeNull()
        ->and($third)->toBeNull()
        ->and($leases->activeCount($officer->id))->toBe(2);

    $leases->release($officer->id, (string) $first);

    $fourth = $leases->acquire($officer->id, 2, 30);

    expect($fourth)->not->toBeNull()
        ->and($leases->activeCount($officer->id))->toBe(2);
});
