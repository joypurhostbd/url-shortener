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
            'APP_ENV',
            'APP_DEBUG',
            'APP_VERSION',
            'DB_CONNECTION',
            'DB_HOST',
            'DB_PORT',
            'DB_DATABASE',
            'DB_USERNAME',
            'DB_PASSWORD',
            'CACHE_STORE',
            'SESSION_DRIVER',
            'QUEUE_CONNECTION',
            'REDIS_HOST',
            'REDIS_PORT',
            'REDIS_PASSWORD',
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

    'git' => [
        'strategy' => env('SYSTEM_GIT_DEPLOY_STRATEGY', 'in_place'),
        'base_path' => env('SYSTEM_GIT_BASE_PATH', ''),
        'key_dir' => env('SYSTEM_GIT_KEY_DIR', storage_path('app/private/git-deploy')),
        'allowed_hosts' => array_values(array_filter(array_map(
            static fn (string $h): string => strtolower(trim($h)),
            explode(',', (string) env('SYSTEM_GIT_ALLOWED_HOSTS', '')),
        ))),
        'keep_releases' => (int) env('SYSTEM_GIT_KEEP_RELEASES', 5),
        'command_timeout' => (int) env('SYSTEM_GIT_COMMAND_TIMEOUT', 600),
        'min_free_bytes' => (int) env('SYSTEM_GIT_MIN_FREE_BYTES', 52428800),
        'composer_bin' => env('SYSTEM_GIT_COMPOSER_BIN', 'composer'),
        'npm_bin' => env('SYSTEM_GIT_NPM_BIN', 'npm'),
    ],
];
