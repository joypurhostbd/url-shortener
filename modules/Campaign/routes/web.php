<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Campaign\Http\Controllers\CampaignAnalyticsController;
use Modules\Campaign\Http\Controllers\CampaignHubController;
use Modules\Campaign\Http\Controllers\CampaignRotatorController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/campaigns', 'campaign::manage')->name('campaigns.index');
    Route::get('/campaigns/{publicId}/analytics', [CampaignAnalyticsController::class, 'show'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('campaigns.analytics');
    Route::get('/campaigns/{publicId}/analytics/export', [CampaignAnalyticsController::class, 'export'])
        ->where('publicId', '[0-9A-HJKMNP-TV-Z]{26}')
        ->name('campaigns.analytics.export');
});

Route::get('/c/{slug}', CampaignHubController::class)
    ->where('slug', '[a-zA-Z0-9_-]{3,100}')
    ->middleware('throttle:120,1')
    ->name('campaign.hub');

Route::get('/r/{slug}', CampaignRotatorController::class)
    ->where('slug', '[a-zA-Z0-9_-]{3,100}')
    ->middleware('throttle:120,1')
    ->name('campaign.rotator');
