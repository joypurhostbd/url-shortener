<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Identity\Http\Controllers\IdentityController;

Route::middleware('guest')->group(function (): void {
    Route::get('/auth/social/{provider}/redirect', [IdentityController::class, 'redirect'])
        ->name('identity.social.redirect');
    Route::get('/auth/social/{provider}/callback', [IdentityController::class, 'callback'])
        ->name('identity.social.callback');
});
