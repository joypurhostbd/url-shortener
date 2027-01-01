<?php

declare(strict_types=1);

namespace Modules\Identity\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Core\Contracts\FeatureManager;
use Modules\Identity\Services\FacebookOAuthProvider;
use Modules\Identity\Services\GoogleOAuthProvider;
use Modules\Identity\Services\SocialAuthManager;
use Modules\Identity\Services\XTwitterOAuthProvider;

class IdentityServiceProvider extends ServiceProvider
{
    protected string $name = 'Identity';

    protected string $nameLower = 'identity';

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
    }

    public function register(): void
    {
        $this->app->register(EventServiceProvider::class);
        $this->app->register(RouteServiceProvider::class);

        $this->app->singleton(GoogleOAuthProvider::class);
        $this->app->singleton(FacebookOAuthProvider::class);
        $this->app->singleton(XTwitterOAuthProvider::class);

        $this->app->singleton(SocialAuthManager::class, static function ($app): SocialAuthManager {
            return new SocialAuthManager(
                $app->make(FeatureManager::class),
                [
                    $app->make(GoogleOAuthProvider::class),
                    $app->make(FacebookOAuthProvider::class),
                    $app->make(XTwitterOAuthProvider::class),
                ],
            );
        });
    }
}
