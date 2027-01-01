<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\System\Http\Controllers\GitWebhookController;

Route::middleware(['throttle:20,1'])
    ->post('/webhooks/system/git/{provider}', [GitWebhookController::class, 'handle'])
    ->whereIn('provider', ['github', 'gitlab'])
    ->name('system.git.webhook');
