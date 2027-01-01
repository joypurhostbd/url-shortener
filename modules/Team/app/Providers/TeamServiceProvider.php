<?php

declare(strict_types=1);

namespace Modules\Team\Providers;

use Livewire\Livewire;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Livewire\TeamManager;
use Modules\Team\Services\SessionWorkspaceContext;
use Nwidart\Modules\Support\ModuleServiceProvider;

class TeamServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Team';

    protected string $nameLower = 'team';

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

        $this->app->singleton(WorkspaceContext::class, SessionWorkspaceContext::class);
    }

    public function boot(): void
    {
        parent::boot();

        Livewire::component('team::team-manager', TeamManager::class);
    }
}
