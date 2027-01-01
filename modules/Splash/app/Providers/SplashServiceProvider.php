<?php

declare(strict_types=1);

namespace Modules\Splash\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Splash\Contracts\MediaPageDetector;
use Modules\Splash\Contracts\SplashResolver;
use Modules\Splash\Livewire\SplashManager;
use Modules\Splash\Models\SplashPage;
use Modules\Splash\Policies\SplashPagePolicy;
use Modules\Splash\Services\DefaultMediaPageDetector;
use Modules\Splash\Services\EloquentSplashResolver;
use Nwidart\Modules\Support\ModuleServiceProvider;

class SplashServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Splash';

    protected string $nameLower = 'splash';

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

        $this->app->singleton(SplashResolver::class, EloquentSplashResolver::class);
        $this->app->singleton(MediaPageDetector::class, DefaultMediaPageDetector::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(SplashPage::class, SplashPagePolicy::class);

        Livewire::component('splash::splash-manager', SplashManager::class);
    }
}
