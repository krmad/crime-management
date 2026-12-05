<?php

use App\Enums\UserRole;
use App\Models\CrimeCase;
use App\Models\User;
use App\PreventionAnalytics;
use Illuminate\Support\Carbon;

function analyticsUser(UserRole $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('hotspots aggregate only cases visible to the user', function () {
    $this->freezeTime();

    $officer = analyticsUser(UserRole::PoliceOfficer);
    $otherOfficer = analyticsUser(UserRole::PoliceOfficer);

    CrimeCase::factory()->withCreator($officer)->create([
        'location' => 'Downtown District',
        'area_key' => 'downtown district',
        'crime_type' => 'Burglary',
        'incident_date' => now()->subDay(),
    ]);
    CrimeCase::factory()->withCreator($officer)->create([
        'location' => 'Downtown District',
        'area_key' => 'downtown district',
        'crime_type' => 'Burglary',
        'incident_date' => now()->subHours(2),
    ]);
    CrimeCase::factory()->withCreator($otherOfficer)->create([
        'location' => 'North Harbor',
        'area_key' => 'north harbor',
        'crime_type' => 'Assault',
        'incident_date' => now()->subDay(),
    ]);

    $response = $this->actingAs($officer)->get(route('prevention.hotspots'));

    $response->assertOk()->assertViewIs('prevention.hotspots');

    $hotspots = $response->viewData('hotspots');

    expect($hotspots)->toHaveCount(1)
        ->and($hotspots[0]['areaKey'])->toBe('downtown district')
        ->and($hotspots[0]['total'])->toBe(2);
});

test('trends report exact monthly totals and rising indicators', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00'));

    $admin = analyticsUser(UserRole::Administrator);

    $case = function (string $type, Carbon $incidentDate) use ($admin): void {
        CrimeCase::factory()->withCreator($admin)->create([
            'location' => 'Downtown District',
            'area_key' => 'downtown district',
            'crime_type' => $type,
            'incident_date' => $incidentDate,
        ]);
    };

    $case('Burglary', Carbon::parse('2026-06-02 10:00:00'));
    $case('Burglary', Carbon::parse('2026-06-20 10:00:00'));
    $case('Assault', Carbon::parse('2026-06-25 10:00:00'));
    $case('Burglary', Carbon::parse('2026-05-10 10:00:00'));
    $case('Fraud', Carbon::parse('2025-05-11 10:00:00'));

    $trends = app(PreventionAnalytics::class)->trends($admin, 365, 6, 10);
    $months = collect($trends['months'])->keyBy('key');

    expect($months->keys()->all())->toBe([
        '2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06',
    ])
        ->and($months['2026-01']['total'])->toBe(0)
        ->and($months['2026-02']['total'])->toBe(0)
        ->and($months['2026-03']['total'])->toBe(0)
        ->and($months['2026-04']['total'])->toBe(0)
        ->and($months['2026-05']['total'])->toBe(1)
        ->and($months['2026-06']['total'])->toBe(3);

    $byType = collect($trends['byType'])->keyBy('label');

    expect($byType['Burglary'])->toMatchArray([
        'current' => 2,
        'previous' => 1,
        'indicator' => 'rising',
    ])
        ->and($byType['Assault'])->toMatchArray([
            'current' => 1,
            'previous' => 0,
            'indicator' => 'rising',
        ])
        ->and($byType->has('Fraud'))->toBeFalse();

    $byArea = collect($trends['byArea'])->keyBy('label');

    expect($byArea['Downtown District'])->toMatchArray([
        'current' => 3,
        'previous' => 1,
        'indicator' => 'rising',
    ]);
});

test('patrol bucketing converts stored UTC timestamps to the app timezone', function () {
    $this->travelTo(Carbon::parse('2026-06-15 12:00:00'));

    $admin = analyticsUser(UserRole::Administrator);

    CrimeCase::factory()->withCreator($admin)->create([
        'location' => 'Downtown District',
        'area_key' => 'downtown district',
        'crime_type' => 'Burglary',
        'incident_date' => Carbon::parse('2026-06-10 20:30:00', 'UTC'),
    ]);

    $patrols = app(PreventionAnalytics::class)->patrols($admin, 365, 3, 10);

    expect(config('app.timezone'))->toBe('Africa/Addis_Ababa')
        ->and($patrols)->toHaveCount(1)
        ->and($patrols[0]['windowStart'])->toBe(21)
        ->and($patrols[0]['window'])->toBe('21:00–00:00')
        ->and($patrols[0]['dayType'])->toBe('weekday');
});

test('trends and patrol pages render for an administrator', function (string $routeName) {
    $this->freezeTime();

    $admin = analyticsUser(UserRole::Administrator);

    CrimeCase::factory()->withCreator($admin)->create([
        'location' => 'Downtown District',
        'area_key' => 'downtown district',
        'crime_type' => 'Burglary',
        'incident_date' => now()->subDay(),
    ]);

    $this->actingAs($admin)->get(route($routeName))->assertOk();
})->with([
    'trends' => ['prevention.trends'],
    'patrols' => ['prevention.patrols'],
]);

test('a judge cannot access prevention analytics', function (string $routeName) {
    $judge = analyticsUser(UserRole::Judge);

    $this->actingAs($judge)->get(route($routeName))->assertForbidden();
})->with([
    'hotspots' => ['prevention.hotspots'],
    'trends' => ['prevention.trends'],
    'patrols' => ['prevention.patrols'],
]);
