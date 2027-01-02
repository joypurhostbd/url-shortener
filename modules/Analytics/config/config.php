<?php

declare(strict_types=1);

return [
    'name' => 'Analytics',

    'maxmind_db_path' => env('MAXMIND_GEOLITE2_CITY_PATH', storage_path('app/geoip/GeoLite2-City.mmdb')),
    'default_range_days' => (int) env('ANALYTICS_DEFAULT_RANGE_DAYS', 30),
    'allowed_ranges' => [7, 30, 90],
    'export_max_rows' => (int) env('ANALYTICS_EXPORT_MAX_ROWS', 50000),
    'recording_mode' => env('ANALYTICS_RECORDING_MODE', 'after_response'),
];
