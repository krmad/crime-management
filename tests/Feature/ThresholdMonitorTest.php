<?php

use App\Models\CrimeCase;
use App\Models\PreventionThreshold;
use App\Models\PreventionThresholdAlert;
use App\Models\User;
use App\ThresholdMonitor;

test('the monitor creates an alert when a threshold is met and respects cooldown', function () {
    $this->freezeTime();

    $creator = User::factory()->create();
    $threshold = PreventionThreshold::factory()
        ->forArea('downtown district')
        ->create([
            'window_minutes' => 60,
            'incident_count' => 2,
            'cooldown_minutes' => 60,
            'created_by' => $creator->getKey(),
        ]);

    CrimeCase::factory()->withCreator($creator)->count(2)->create([
        'location' => 'Downtown District',
        'area_key' => 'downtown district',
        'incident_date' => now()->subMinutes(10),
    ]);

    $alerts = app(ThresholdMonitor::class)->check();

    expect($alerts)->toHaveCount(1)
        ->and($alerts[0]->threshold_id)->toBe($threshold->getKey())
        ->and($alerts[0]->incident_count)->toBe(2);

    app(ThresholdMonitor::class)->check();

    expect(PreventionThresholdAlert::query()->count())->toBe(1);
});

test('the monitor ignores inactive thresholds', function () {
    $this->freezeTime();

    $creator = User::factory()->create();
    PreventionThreshold::factory()
        ->forArea('downtown district')
        ->create(['is_active' => false, 'incident_count' => 1]);

    CrimeCase::factory()->withCreator($creator)->create([
        'location' => 'Downtown District',
        'area_key' => 'downtown district',
        'incident_date' => now()->subMinutes(10),
    ]);

    expect(app(ThresholdMonitor::class)->check())->toHaveCount(0);
});

test('the monitor ignores incidents outside the configured window', function () {
    $this->freezeTime();

    $creator = User::factory()->create();
    PreventionThreshold::factory()
        ->forArea('downtown district')
        ->create(['window_minutes' => 60, 'incident_count' => 1]);

    CrimeCase::factory()->withCreator($creator)->create([
        'location' => 'Downtown District',
        'area_key' => 'downtown district',
        'incident_date' => now()->subHours(2),
        'created_at' => now()->subHours(2),
    ]);

    expect(app(ThresholdMonitor::class)->check())->toHaveCount(0);
});
