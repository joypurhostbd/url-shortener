<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Developer\Http\Controllers\ApiAccountController;
use Modules\Developer\Http\Controllers\ApiLinkController;
use Modules\Developer\Http\Controllers\OpenApiSpecController;
use Modules\Developer\Http\Middleware\EnsureApiAccess;

Route::get('/v1/openapi.json', OpenApiSpecController::class)->name('developer.openapi');

Route::prefix('v1')
    ->middleware(['auth:sanctum', EnsureApiAccess::class, 'throttle:60,1'])
    ->group(function (): void {
        Route::get('/me', [ApiAccountController::class, 'me']);
        Route::get('/domains', [ApiAccountController::class, 'domains']);

        Route::get('/links', [ApiLinkController::class, 'index']);
        Route::post('/links', [ApiLinkController::class, 'store']);
        Route::get('/links/{publicId}', [ApiLinkController::class, 'show']);
        Route::patch('/links/{publicId}', [ApiLinkController::class, 'update']);
        Route::delete('/links/{publicId}', [ApiLinkController::class, 'destroy']);
        Route::get('/links/{publicId}/stats', [ApiLinkController::class, 'stats']);
    });
