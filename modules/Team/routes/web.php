<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Team\Http\Controllers\InvitationController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::view('/team', 'team::manage')->name('team.index');
    Route::get('/invitations/{token}', [InvitationController::class, 'accept'])
        ->where('token', '[a-f0-9]{64}')
        ->name('team.invitations.accept');
});
