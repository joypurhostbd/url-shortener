<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Appearance\Http\Controllers\AppearanceController;

Route::get('/theme-scheme/{scheme}', [AppearanceController::class, 'switchScheme'])
    ->where('scheme', 'default|light|dark')
    ->name('appearance.scheme');
