<?php

declare(strict_types=1);

namespace Modules\Cms\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class CmsServiceProvider extends ServiceProvider
{
    protected string $name = 'Cms';

    protected string $nameLower = 'cms';

    public function boot(): void
    {
        $configPath = module_path($this->name, 'config/config.php');
        if (is_file($configPath)) {
            $this->mergeConfigFrom($configPath, $this->nameLower);
        }

        $viewsPath = module_path($this->name, 'resources/views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $this->nameLower);
            Blade::anonymousComponentPath($viewsPath.'/components', $this->nameLower);
        }

        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));
    }

    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
    }
}
