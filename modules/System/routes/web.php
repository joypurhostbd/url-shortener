<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\System\Http\Controllers\SystemController;
use Modules\System\Http\Middleware\EnsureNotInstalled;

Route::middleware([EnsureNotInstalled::class, 'throttle:10,1'])
    ->prefix('install')
    ->group(function (): void {
        Route::get('/', [SystemController::class, 'index'])->name('system.install.index');
        Route::post('/complete', [SystemController::class, 'complete'])->name('system.install.complete');
    });
