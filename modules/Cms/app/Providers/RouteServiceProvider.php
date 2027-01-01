<?php

declare(strict_types=1);

namespace Modules\Cms\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public function map(): void
    {
        $webRoutes = module_path('Cms', 'routes/web.php');
        if (is_file($webRoutes)) {
            Route::middleware('web')->group($webRoutes);
        }
    }
}
