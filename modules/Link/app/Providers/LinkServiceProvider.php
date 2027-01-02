<?php

declare(strict_types=1);

namespace Modules\Link\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Modules\Analytics\Contracts\SubjectAuthorizer;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Link\Contracts\LinkManager as LinkManagerContract;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Contracts\SlugGenerator;
use Modules\Link\Livewire\GuestShortener;
use Modules\Link\Livewire\LinkManager;
use Modules\Link\Models\Link;
use Modules\Link\Policies\LinkPolicy;
use Modules\Link\Repositories\CachedEloquentLinkRepository;
use Modules\Link\Services\DefaultLinkManager;
use Modules\Link\Services\RandomBase62SlugGenerator;
use Nwidart\Modules\Support\ModuleServiceProvider;

class LinkServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Link';

    protected string $nameLower = 'link';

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
            LinkRepository::class,
            static function (Application $app): LinkRepository {
                /** @var CacheFactory $cacheFactory */
                $cacheFactory = $app->make(CacheFactory::class);

                return new CachedEloquentLinkRepository(
                    cache: $cacheFactory->store(),
                    cachePrefix: (string) config('link.cache_prefix', 'link:resolve:'),
                    cacheTtlSeconds: (int) config('link.cache_ttl_seconds', 3600),
                );
            },
        );

        $this->app->singleton(
            SlugGenerator::class,
            static function (Application $app): SlugGenerator {
                /** @var list<string> $reserved */
                $reserved = array_values(array_map(
                    static fn (mixed $item): string => strtolower((string) $item),
                    (array) config('link.reserved_slugs', []),
                ));

                return new RandomBase62SlugGenerator(
                    links: $app->make(LinkRepository::class),
                    alphabet: (string) config('link.slug_alphabet', '23456789abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ'),
                    defaultLength: (int) config('link.slug_length', 6),
                    maxAttempts: (int) config('link.slug_max_attempts', 12),
                    reservedSlugs: $reserved,
                );
            },
        );
        $this->app->singleton(LinkManagerContract::class, DefaultLinkManager::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Link::class, LinkPolicy::class);

        $this->app->make(SubjectAuthorizer::class)->register(
            AnalyticsSubjectType::Link,
            static function (User $user, int $subjectId): bool {
                $link = Link::query()->find($subjectId);

                return $link instanceof Link && Gate::forUser($user)->allows('view', $link);
            },
        );

        Livewire::component('link::guest-shortener', GuestShortener::class);
        Livewire::component('link::link-manager', LinkManager::class);

        $this->configureRateLimiters();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('shorten-guest', static fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip() ?: 'guest'));

        RateLimiter::for('shorten-auth', static fn (Request $request): Limit => Limit::perMinute(60)->by((string) ($request->user()?->getAuthIdentifier() ?: $request->ip())));

        RateLimiter::for('link-unlock', static fn (Request $request): Limit => Limit::perMinute(10)->by(($request->ip() ?: 'guest').'|'.(string) $request->route('publicId', '')));
    }
}
