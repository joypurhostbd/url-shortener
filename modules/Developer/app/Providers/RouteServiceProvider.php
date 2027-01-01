<?php

declare(strict_types=1);

namespace Modules\Developer\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public function map(): void
    {
        $webRoutes = module_path('Developer', 'routes/web.php');
        if (is_file($webRoutes)) {
            Route::middleware('web')->group($webRoutes);
        }

        $apiRoutes = module_path('Developer', 'routes/api.php');
        if (is_file($apiRoutes)) {
            Route::prefix('api')->middleware('api')->group($apiRoutes);
        }
    }
}
