<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\BioPage\Http\Controllers\BioAnalyticsController;
use Modules\BioPage\Http\Controllers\PublicBioController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/bio-pages', 'biopage::manage')->name('bio.index');
    Route::get('/bio-pages/{publicId}/edit', static function (string $publicId) {
        return view('biopage::edit', ['publicId' => $publicId]);
    })
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('bio.edit');
    Route::get('/bio-pages/{publicId}/analytics', [BioAnalyticsController::class, 'show'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('bio.analytics');
    Route::get('/bio-pages/{publicId}/analytics/export', [BioAnalyticsController::class, 'export'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('bio.analytics.export');
});

Route::get('/@{slug}/go/{blockPublicId}', [PublicBioController::class, 'outbound'])
    ->where('slug', '[a-zA-Z0-9_-]{3,100}')
    ->where('blockPublicId', '[0-9A-HJKMNP-TV-Z]{26}')
    ->middleware('throttle:120,1')
    ->name('bio.outbound');

Route::get('/@{slug}', [PublicBioController::class, 'show'])
    ->where('slug', '[a-zA-Z0-9_-]{3,100}')
    ->middleware('throttle:120,1')
    ->name('bio.public');
