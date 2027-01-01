<?php

declare(strict_types=1);

namespace Modules\Domain\Providers;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Domain\Contracts\DnsVerifier;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Livewire\CustomDomainManager;
use Modules\Domain\Models\Domain;
use Modules\Domain\Policies\DomainPolicy;
use Modules\Domain\Repositories\CachedEloquentDomainResolver;
use Modules\Domain\Services\NativeDnsVerifier;
use Nwidart\Modules\Support\ModuleServiceProvider;

class DomainServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Domain';

    protected string $nameLower = 'domain';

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
            DomainResolver::class,
            static function (Application $app): DomainResolver {
                /** @var CacheFactory $cacheFactory */
                $cacheFactory = $app->make(CacheFactory::class);

                return new CachedEloquentDomainResolver(
                    cache: $cacheFactory->store(),
                    cachePrefix: (string) config('domain.cache_prefix', 'domain:resolve:'),
                    cacheTtlSeconds: (int) config('domain.cache_ttl_seconds', 3600),
                );
            },
        );

        $this->app->singleton(DnsVerifier::class, NativeDnsVerifier::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Domain::class, DomainPolicy::class);

        Livewire::component('domain::custom-domain-manager', CustomDomainManager::class);
    }
}
