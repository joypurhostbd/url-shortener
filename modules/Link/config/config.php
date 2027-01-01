<?php

declare(strict_types=1);

return [
    'name' => 'Link',

    'cache_prefix' => env('LINK_CACHE_PREFIX', 'link:resolve:'),
    'cache_ttl_seconds' => (int) env('LINK_CACHE_TTL', 3600),

    'slug_length' => (int) env('LINK_SLUG_LENGTH', 6),
    'slug_max_attempts' => (int) env('LINK_SLUG_MAX_ATTEMPTS', 12),
    'slug_alphabet' => '23456789abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ',

    'anonymous_history_limit' => (int) env('LINK_ANONYMOUS_HISTORY_LIMIT', 10),
    'anonymous_cookie_name' => env('LINK_ANONYMOUS_COOKIE', 'jph_anon_links'),
    'anonymous_cookie_minutes' => (int) env('LINK_ANONYMOUS_COOKIE_MINUTES', 43200),

    'reserved_slugs' => [
        'admin',
        'analytics',
        'api',
        'assets',
        'bio',
        'bio-pages',
        'build',
        'confirm-password',
        'dashboard',
        'email',
        'favicon.ico',
        'filament',
        'flux',
        'forgot-password',
        'l',
        'links',
        'livewire',
        'login',
        'logout',
        'password',
        'q',
        'qr',
        'qr-codes',
        'register',
        'reset-password',
        'robots.txt',
        'sanctum',
        'settings',
        'sitemap.xml',
        'storage',
        'two-factor-challenge',
        'u',
        'up',
        'user',
    ],
];
