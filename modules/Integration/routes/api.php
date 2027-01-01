<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Developer\Http\Middleware\EnsureApiAccess;
use Modules\Integration\Http\Controllers\ZapierHookController;

Route::prefix('v1/hooks')
    ->middleware(['auth:sanctum', EnsureApiAccess::class, 'throttle:60,1'])
    ->group(function (): void {
        Route::get('/', [ZapierHookController::class, 'index']);
        Route::post('/subscribe', [ZapierHookController::class, 'subscribe']);
        Route::delete('/{publicId}', [ZapierHookController::class, 'unsubscribe']);
    });
