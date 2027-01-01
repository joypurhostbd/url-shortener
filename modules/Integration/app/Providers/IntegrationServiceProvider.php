<?php

declare(strict_types=1);

namespace Modules\Integration\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Modules\Integration\Models\WebhookEndpoint;
use Modules\Integration\Policies\WebhookPolicy;

class IntegrationServiceProvider extends ServiceProvider
{
    protected string $name = 'Integration';

    protected string $nameLower = 'integration';

    public function boot(): void
    {
        $configPath = module_path($this->name, 'config/config.php');
        if (is_file($configPath)) {
            $this->mergeConfigFrom($configPath, $this->nameLower);
        }

        $viewsPath = module_path($this->name, 'resources/views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $this->nameLower);
        }

        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));
        Gate::policy(WebhookEndpoint::class, WebhookPolicy::class);
    }

    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);
    }
}
