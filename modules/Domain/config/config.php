<?php

declare(strict_types=1);

$appUrl = env('APP_URL', 'http://localhost');
$urlString = is_string($appUrl) ? $appUrl : 'http://localhost';
$parsedScheme = parse_url($urlString, PHP_URL_SCHEME);
$parsedHost = parse_url($urlString, PHP_URL_HOST);

return [
    'name' => 'Domain',

    'cache_prefix' => env('DOMAIN_CACHE_PREFIX', 'domain:resolve:'),
    'cache_ttl_seconds' => (int) env('DOMAIN_CACHE_TTL', 3600),

    'default_scheme' => is_string($parsedScheme) && $parsedScheme !== '' ? strtolower($parsedScheme) : 'https',
    'default_host' => is_string($parsedHost) && $parsedHost !== '' ? strtolower($parsedHost) : 'localhost',
];
