<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Localization\Http\Controllers\LocalizationController;

Route::get('/locale/{code}', [LocalizationController::class, 'switch'])
    ->where('code', '[a-zA-Z0-9_-]{2,12}')
    ->name('localization.switch');
