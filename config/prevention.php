<?php

return [
    'analysis_days' => (int) env('PREVENTION_ANALYSIS_DAYS', 365),
    'hotspot_limit' => (int) env('PREVENTION_HOTSPOT_LIMIT', 10),
    'trend_periods' => (int) env('PREVENTION_TREND_PERIODS', 6),
    'patrol_window_hours' => (int) env('PREVENTION_PATROL_WINDOW_HOURS', 3),
    'patrol_limit' => (int) env('PREVENTION_PATROL_LIMIT', 10),
    'threshold' => [
        'default_window_minutes' => (int) env('PREVENTION_THRESHOLD_WINDOW_MINUTES', 1440),
        'default_incident_count' => (int) env('PREVENTION_THRESHOLD_INCIDENT_COUNT', 5),
        'default_cooldown_minutes' => (int) env('PREVENTION_THRESHOLD_COOLDOWN_MINUTES', 60),
    ],
];
