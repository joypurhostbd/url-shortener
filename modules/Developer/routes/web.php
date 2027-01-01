<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Developer\Http\Controllers\DeveloperController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/developer', [DeveloperController::class, 'index'])->name('developer.index');
});
