<?php

declare(strict_types=1);

namespace Modules\Core\Providers;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Contracts\Foundation\Application;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Repositories\CachedEloquentSettingsRepository;
use Modules\Core\Services\SettingsFeatureManager;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CoreServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Core';

    protected string $nameLower = 'core';

    /**
     * @var list<class-string>
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(
            SettingsRepository::class,
            static function (Application $app): SettingsRepository {
                /** @var CacheFactory $cacheFactory */
                $cacheFactory = $app->make(CacheFactory::class);

                /** @var Encrypter $encrypter */
                $encrypter = $app->make(Encrypter::class);

                return new CachedEloquentSettingsRepository(
                    cache: $cacheFactory->store(),
                    encrypter: $encrypter,
                    cachePrefix: (string) config('core.settings.cache_prefix', 'core:settings:group:'),
                    cacheTtlSeconds: (int) config('core.settings.cache_ttl_seconds', 3600),
                );
            },
        );

        $this->app->singleton(
            FeatureManager::class,
            static fn (Application $app): FeatureManager => new SettingsFeatureManager(
                settings: $app->make(SettingsRepository::class),
            ),
        );
    }
}
