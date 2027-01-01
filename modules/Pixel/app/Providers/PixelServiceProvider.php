<?php

declare(strict_types=1);

namespace Modules\Pixel\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Pixel\Contracts\PixelResolver;
use Modules\Pixel\Livewire\PixelManager;
use Modules\Pixel\Models\Pixel;
use Modules\Pixel\Policies\PixelPolicy;
use Modules\Pixel\Services\EloquentPixelResolver;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PixelServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Pixel';

    protected string $nameLower = 'pixel';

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

        $this->app->singleton(PixelResolver::class, EloquentPixelResolver::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Pixel::class, PixelPolicy::class);

        Livewire::component('pixel::pixel-manager', PixelManager::class);
    }
}
