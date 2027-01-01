<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Integration\Http\Controllers\IntegrationController;
use Modules\Integration\Http\Controllers\SlackCommandController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/integrations', [IntegrationController::class, 'index'])->name('integrations.index');
});

Route::post('/webhooks/integrations/slack/command', SlackCommandController::class)
    ->middleware('throttle:60,1')
    ->name('integration.slack.command');
