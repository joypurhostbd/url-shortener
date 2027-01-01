<?php

declare(strict_types=1);

return [
    'name' => 'Localization',
    'cache_prefix' => env('LOCALIZATION_CACHE_PREFIX', 'i18n:'),
    'cache_ttl_seconds' => (int) env('LOCALIZATION_CACHE_TTL', 3600),
    'session_key' => 'jph_locale',
    'cookie_name' => 'jph_locale',
];
