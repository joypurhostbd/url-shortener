<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Zero-terminal Stage 1 pre-flight bootstrapper (never runs once installed.lock exists)
$installedLock = __DIR__.'/../storage/app/installed.lock';
if (! is_file($installedLock)) {
    $autoloadPath = __DIR__.'/../vendor/autoload.php';
    $envPath = __DIR__.'/../.env';

    $rawKey = getenv('APP_KEY');
    if (! is_string($rawKey) || trim($rawKey) === '') {
        $rawKey = is_string($_SERVER['APP_KEY'] ?? null) ? trim($_SERVER['APP_KEY']) : '';
    }

    if ($rawKey === '' && is_file($envPath)) {
        $envContent = @file_get_contents($envPath);
        if ($envContent === false) {
            // Fail closed if .env exists but is unreadable — never hijack an existing install
            $rawKey = '__UNREADABLE_EXISTING_ENV__';
        } elseif (preg_match('/^APP_KEY=[\'"]?(base64:[A-Za-z0-9+\/=]+)[\'"]?/m', $envContent, $keyMatch) === 1) {
            $rawKey = $keyMatch[1];
        }
    }

    $hasValidAppKey = $rawKey === '__UNREADABLE_EXISTING_ENV__'
        || (str_starts_with($rawKey, 'base64:') && strlen((string) base64_decode(substr($rawKey, 7), true)) === 32);

    if (! is_file($autoloadPath) || ! $hasValidAppKey) {
        require __DIR__.'/../bootstrap/web_installer.php';
        exit;
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
