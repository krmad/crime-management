<?php

use App\Enums\UserRole;
use App\Models\GunshotAlert;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    Cache::flush();

    config([
        'gunshot.stream_lifetime_seconds' => 1,
        'gunshot.stream_poll_seconds' => 1,
        'gunshot.stream_heartbeat_seconds' => 60,
        'gunshot.stream_role_check_seconds' => 60,
        'gunshot.stream_max_per_user' => 2,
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
    $cacheKey = 'gunshot-streams:'.$officer->getKey();

    Cache::put($cacheKey, 2, now()->addMinute());

    $this->actingAs($officer)->get(route('gunshots.stream'))->assertStatus(429);

    expect((int) Cache::get($cacheKey))->toBe(2);
});

test('the stream counter survives beyond the lifetime cap', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $cacheKey = 'gunshot-streams:'.$officer->getKey();

    $response = $this->actingAs($officer)->get(route('gunshots.stream'));

    $response->assertOk();
    $response->streamedContent();

    expect(Cache::get($cacheKey))->toBe(0);

    $this->travel(2)->seconds();

    expect(Cache::get($cacheKey))->toBe(0);
});

test('a stale counter from a dead stream expires and is released without going negative', function () {
    $officer = gunshotStreamUser(UserRole::PoliceOfficer);
    $cacheKey = 'gunshot-streams:'.$officer->getKey();

    Cache::put($cacheKey, 2, now()->addSecond());

    $this->travel(2)->seconds();

    $response = $this->actingAs($officer)->get(route('gunshots.stream'));

    $response->assertOk();
    $response->streamedContent();

    expect(Cache::get($cacheKey))->toBe(0);
});
