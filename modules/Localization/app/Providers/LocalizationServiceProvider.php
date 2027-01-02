<?php

declare(strict_types=1);

namespace Modules\Localization\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;
use Modules\Localization\Contracts\TranslationManager;
use Modules\Localization\Http\Middleware\ApplyActiveLocale;
use Modules\Localization\Services\CachedTranslationManager;

class LocalizationServiceProvider extends ServiceProvider
{
    protected string $name = 'Localization';

    protected string $nameLower = 'localization';

    public function boot(Router $router): void
    {
        $router->pushMiddlewareToGroup('web', ApplyActiveLocale::class);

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
        $this->app->register(RouteServiceProvider::class);

        $this->app->singleton(TranslationManager::class, static function (): TranslationManager {
            return new CachedTranslationManager(
                cache: Cache::store(),
                cachePrefix: (string) config('localization.cache_prefix', 'i18n:'),
                ttlSeconds: max(60, (int) config('localization.cache_ttl_seconds', 3600)),
            );
        });
    }
}
