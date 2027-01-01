<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Cms\Http\Controllers\BlogController;
use Modules\Cms\Http\Controllers\CustomPageController;
use Modules\Cms\Http\Controllers\HelpCenterController;

Route::get('/blog', [BlogController::class, 'index'])->name('cms.blog.index');
Route::get('/blog/category/{categorySlug}', [BlogController::class, 'index'])->name('cms.blog.category');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('cms.blog.show');

Route::get('/help', [HelpCenterController::class, 'index'])->name('cms.help.index');
Route::get('/help/{slug}', [HelpCenterController::class, 'show'])->name('cms.help.show');
Route::post('/help/{slug}/feedback', [HelpCenterController::class, 'feedback'])
    ->middleware('throttle:30,1')
    ->name('cms.help.feedback');

Route::get('/pages/{slug}', [CustomPageController::class, 'show'])->name('cms.pages.show');
