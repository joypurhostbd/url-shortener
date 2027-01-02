<?php

declare(strict_types=1);

namespace Modules\Developer\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Modules\Developer\Http\Middleware\EnsureApiAccess;

class DeveloperServiceProvider extends ServiceProvider
{
    protected string $name = 'Developer';

    protected string $nameLower = 'developer';

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('api.access', EnsureApiAccess::class);

        $configPath = module_path($this->name, 'config/config.php');
        if (is_file($configPath)) {
            $this->mergeConfigFrom($configPath, $this->nameLower);
        }

        $viewsPath = module_path($this->name, 'resources/views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $this->nameLower);
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
