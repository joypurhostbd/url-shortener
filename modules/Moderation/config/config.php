<?php

declare(strict_types=1);

return [
    'name' => 'Moderation',

    'cache_key' => env('MODERATION_BLACKLIST_CACHE_KEY', 'moderation:blacklist_rules:active'),
    'cache_ttl_seconds' => (int) env('MODERATION_CACHE_TTL', 3600),

    'allow_private_hosts' => (bool) env('MODERATION_ALLOW_PRIVATE_HOSTS', false),
    'resolve_dns' => env('MODERATION_RESOLVE_DNS'),

    'captcha' => [
        'timeout_seconds' => (int) env('MODERATION_CAPTCHA_TIMEOUT', 5),
        'default_min_score' => (float) env('MODERATION_RECAPTCHA_MIN_SCORE', 0.5),
        'recaptcha_verify_url' => env('RECAPTCHA_VERIFY_URL', 'https://www.google.com/recaptcha/api/siteverify'),
        'turnstile_verify_url' => env('TURNSTILE_VERIFY_URL', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
    ],
];
