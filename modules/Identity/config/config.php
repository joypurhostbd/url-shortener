<?php

declare(strict_types=1);

return [
    'name' => 'Identity',

    'google' => [
        'enabled' => (bool) env('SOCIAL_GOOGLE_ENABLED', false),
        'client_id' => env('SOCIAL_GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('SOCIAL_GOOGLE_CLIENT_SECRET', ''),
    ],

    'facebook' => [
        'enabled' => (bool) env('SOCIAL_FACEBOOK_ENABLED', false),
        'client_id' => env('SOCIAL_FACEBOOK_CLIENT_ID', ''),
        'client_secret' => env('SOCIAL_FACEBOOK_CLIENT_SECRET', ''),
    ],

    'x' => [
        'enabled' => (bool) env('SOCIAL_X_ENABLED', false),
        'client_id' => env('SOCIAL_X_CLIENT_ID', ''),
        'client_secret' => env('SOCIAL_X_CLIENT_SECRET', ''),
    ],
];
