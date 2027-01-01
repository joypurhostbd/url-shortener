<?php

declare(strict_types=1);

return [
    'name' => 'Core',

    /*
    |--------------------------------------------------------------------------
    | Settings Cache Configuration
    |--------------------------------------------------------------------------
    */
    'settings' => [
        'cache_prefix' => env('CORE_SETTINGS_CACHE_PREFIX', 'core:settings:group:'),
        'cache_ttl_seconds' => (int) env('CORE_SETTINGS_CACHE_TTL', 3600),
        'defaults' => [
            'general' => [
                'site_name' => env('APP_NAME', 'JoypurHost Shortener'),
                'support_email' => env('MAIL_FROM_ADDRESS', 'noreply@joypurhost.com'),
            ],
        ],
    ],
];
