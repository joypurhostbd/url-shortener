<?php

declare(strict_types=1);

return [
    'name' => 'Appearance',
    'cache_prefix' => env('APPEARANCE_CACHE_PREFIX', 'appearance:'),
    'cache_ttl_seconds' => (int) env('APPEARANCE_CACHE_TTL', 3600),
    'scheme_session_key' => 'jph_color_scheme',
    'scheme_cookie_name' => 'jph_color_scheme',
];
