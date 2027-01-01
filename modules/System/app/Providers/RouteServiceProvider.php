<?php

declare(strict_types=1);

namespace Modules\System\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public function map(): void
    {
        $webRoutes = module_path('System', 'routes/web.php');
        if (is_file($webRoutes)) {
            Route::middleware('web')->group($webRoutes);
        }

        // Stateless webhook routes (no session/CSRF/locale middleware overhead)
        $webhookRoutes = module_path('System', 'routes/webhooks.php');
        if (is_file($webhookRoutes)) {
            Route::group([], $webhookRoutes);
        }
    }
}
