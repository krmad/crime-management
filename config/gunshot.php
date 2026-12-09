<?php

return [
    'dedup_window_seconds' => (int) env('GUNSHOT_DEDUP_WINDOW_SECONDS', 120),
    'dedup_radius_meters' => (int) env('GUNSHOT_DEDUP_RADIUS_METERS', 500),
    'minimum_confidence' => (float) env('GUNSHOT_MINIMUM_CONFIDENCE', 0.5),
    'rate_limit_per_minute' => (int) env('GUNSHOT_RATE_LIMIT_PER_MINUTE', 60),
    'max_ingest_age_seconds' => (int) env('GUNSHOT_MAX_INGEST_AGE_SECONDS', 300),
    'sensor_offline_after_seconds' => (int) env('GUNSHOT_SENSOR_OFFLINE_AFTER_SECONDS', 300),
    'history_per_page' => (int) env('GUNSHOT_HISTORY_PER_PAGE', 25),
    'stream_lifetime_seconds' => (int) env('GUNSHOT_STREAM_LIFETIME_SECONDS', 60),
    'stream_poll_seconds' => (int) env('GUNSHOT_STREAM_POLL_SECONDS', 2),
    'stream_heartbeat_seconds' => (int) env('GUNSHOT_STREAM_HEARTBEAT_SECONDS', 20),
    'stream_role_check_seconds' => (int) env('GUNSHOT_STREAM_ROLE_CHECK_SECONDS', 30),
    'stream_max_per_user' => (int) env('GUNSHOT_STREAM_MAX_PER_USER', 2),
    'stream_retry_ms' => (int) env('GUNSHOT_STREAM_RETRY_MS', 3000),
    'stream_lease_ttl_seconds' => (int) env('GUNSHOT_STREAM_LEASE_TTL_SECONDS', 30),
    'stream_lease_refresh_seconds' => (int) env('GUNSHOT_STREAM_LEASE_REFRESH_SECONDS', 10),
];
