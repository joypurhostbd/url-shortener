<?php

use Illuminate\Support\Facades\Route;
use Modules\Appearance\Http\Controllers\AppearanceController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('appearances', AppearanceController::class)->only('index')->names('appearance');
});
