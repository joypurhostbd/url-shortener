<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\QrCode\Http\Controllers\QrAnalyticsController;
use Modules\QrCode\Http\Controllers\QrDownloadController;
use Modules\QrCode\Http\Controllers\QrScanController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/qr-codes', 'qrcode::manage')->name('qr.index');
    Route::get('/qr-codes/{publicId}/analytics', [QrAnalyticsController::class, 'show'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('qr.analytics');
    Route::get('/qr-codes/{publicId}/analytics/export', [QrAnalyticsController::class, 'export'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('qr.analytics.export');
});

Route::get('/qr-codes/{publicId}/download/{format}', QrDownloadController::class)
    ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
    ->whereIn('format', ['svg', 'png'])
    ->middleware('throttle:60,1')
    ->name('qr.download');

Route::get('/q/{publicId}', QrScanController::class)
    ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
    ->middleware('throttle:120,1')
    ->name('qr.scan');
