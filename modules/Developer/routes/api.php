<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Developer\Http\Controllers\ApiAccountController;
use Modules\Developer\Http\Controllers\ApiLinkController;
use Modules\Developer\Http\Controllers\OpenApiSpecController;
use Modules\Developer\Http\Middleware\EnsureApiAccess;

Route::get('/v1/openapi.json', OpenApiSpecController::class)
    ->middleware('throttle:60,1')
    ->name('developer.openapi');

Route::prefix('v1')
    ->middleware(['auth:sanctum', 'throttle:60,1'])
    ->group(function (): void {
        Route::middleware(EnsureApiAccess::class.':links:read')->group(function (): void {
            Route::get('/me', [ApiAccountController::class, 'me']);
            Route::get('/domains', [ApiAccountController::class, 'domains']);
            Route::get('/links', [ApiLinkController::class, 'index']);
            Route::get('/links/{publicId}', [ApiLinkController::class, 'show']);
            Route::get('/links/{publicId}/stats', [ApiLinkController::class, 'stats']);
        });

        Route::middleware(EnsureApiAccess::class.':links:write')->group(function (): void {
            Route::post('/links', [ApiLinkController::class, 'store']);
            Route::patch('/links/{publicId}', [ApiLinkController::class, 'update']);
            Route::delete('/links/{publicId}', [ApiLinkController::class, 'destroy']);
        });
    });
