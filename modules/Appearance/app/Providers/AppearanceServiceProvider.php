<?php

declare(strict_types=1);

namespace Modules\Appearance\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;
use Modules\Appearance\Contracts\ThemeResolver;
use Modules\Appearance\Services\CachedThemeResolver;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Core\Contracts\FeatureManager;

class AppearanceServiceProvider extends ServiceProvider
{
    protected string $name = 'Appearance';

    protected string $nameLower = 'appearance';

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

        $this->app->singleton(ThemeResolver::class, static function ($app): ThemeResolver {
            return new CachedThemeResolver(
                cache: Cache::store(),
                features: $app->make(FeatureManager::class),
                entitlements: $app->make(EntitlementChecker::class),
                cachePrefix: (string) config('appearance.cache_prefix', 'appearance:'),
                ttlSeconds: max(60, (int) config('appearance.cache_ttl_seconds', 3600)),
            );
        });
    }
}
