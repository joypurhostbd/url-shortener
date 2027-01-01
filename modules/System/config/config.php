<?php

declare(strict_types=1);

return [
    'name' => 'System',

    'version' => env('APP_VERSION', '1.0.0'),
    'version_file' => storage_path('app/system-version.txt'),
    'min_php' => '8.6.0',

    'installer' => [
        'lock_file' => storage_path('app/installed.lock'),
        'install_token' => env('INSTALLER_TOKEN', ''),
        'allowed_env_keys' => [
            'APP_NAME',
            'APP_URL',
            'APP_VERSION',
        ],
        'required_extensions' => [
            'pdo_mysql',
            'mbstring',
            'openssl',
            'gd',
            'sodium',
            'zip',
            'intl',
        ],
    ],

    'updater' => [
        'channel_url' => env('UPDATE_CHANNEL_URL', ''),
        'public_key' => env('UPDATE_PUBLIC_KEY', ''),
        'allowed_hosts' => array_values(array_filter(array_map(
            static fn (string $h): string => strtolower(trim($h)),
            explode(',', (string) env('UPDATE_ALLOWED_HOSTS', '')),
        ))),
        'backup_dir' => storage_path('app/system-backups'),
        'staging_dir' => storage_path('app/system-updater-tmp'),
        'max_archive_bytes' => (int) env('UPDATE_MAX_ARCHIVE_BYTES', 52428800), // 50 MB
        'max_entries' => (int) env('UPDATE_MAX_ENTRIES', 5000),
        'max_uncompressed_bytes' => (int) env('UPDATE_MAX_UNCOMPRESSED_BYTES', 209715200), // 200 MB
        'protected_prefixes' => [
            '.env',
            '.git/',
            'storage/',
            'bootstrap/cache/',
            'public/storage/',
        ],
    ],
];
