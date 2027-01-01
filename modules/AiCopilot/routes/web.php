<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\AiCopilot\Http\Controllers\AiCopilotController;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/ai-copilot', [AiCopilotController::class, 'index'])->name('ai-copilot.index');
});
