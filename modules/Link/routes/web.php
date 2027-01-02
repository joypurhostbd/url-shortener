<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Link\Http\Controllers\LinkAnalyticsController;
use Modules\Link\Http\Controllers\RedirectController;
use Modules\Link\Http\Controllers\UnlockLinkController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/links', 'link::manage')->name('links.index');
    Route::get('/links/{publicId}/analytics', [LinkAnalyticsController::class, 'show'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('links.analytics');
    Route::get('/links/{publicId}/analytics/export', [LinkAnalyticsController::class, 'export'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('links.analytics.export');
});

Route::get('/l/{publicId}/unlock', [UnlockLinkController::class, 'show'])
    ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
    ->name('link.unlock.show');

Route::post('/l/{publicId}/unlock', [UnlockLinkController::class, 'store'])
    ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
    ->middleware('throttle:link-unlock')
    ->name('link.unlock.store');

// Catch-all short link redirect route (registered last via Module RouteServiceProvider::booted)
Route::get('/{slug}', RedirectController::class)
    ->where('slug', '[A-Za-z0-9][A-Za-z0-9_-]{0,127}')
    ->middleware('throttle:180,1')
    ->name('link.redirect');
