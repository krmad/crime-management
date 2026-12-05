<?php

return [
    'dedup_window_seconds' => (int) env('GUNSHOT_DEDUP_WINDOW_SECONDS', 120),
    'dedup_radius_meters' => (int) env('GUNSHOT_DEDUP_RADIUS_METERS', 500),
    'minimum_confidence' => (float) env('GUNSHOT_MINIMUM_CONFIDENCE', 0.5),
    'rate_limit_per_minute' => (int) env('GUNSHOT_RATE_LIMIT_PER_MINUTE', 60),
    'max_ingest_age_seconds' => (int) env('GUNSHOT_MAX_INGEST_AGE_SECONDS', 300),
];
