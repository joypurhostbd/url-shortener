<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Administration Panel Path
    |--------------------------------------------------------------------------
    */
    'path' => env('ADMIN_PANEL_PATH', 'admin'),

    /*
    |--------------------------------------------------------------------------
    | Super Admin Bootstrap Credentials
    |--------------------------------------------------------------------------
    |
    | Used exclusively by SuperAdminSeeder during initial environment setup.
    | Both email and password must be supplied via environment variables.
    |
    */
    'super_admin' => [
        'name' => env('ADMIN_NAME', 'Super Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],
];
