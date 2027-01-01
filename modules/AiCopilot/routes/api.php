<?php

use Illuminate\Support\Facades\Route;
use Modules\AiCopilot\Http\Controllers\AiCopilotController;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('aicopilots', AiCopilotController::class)->only('index')->names('aicopilot');
});
