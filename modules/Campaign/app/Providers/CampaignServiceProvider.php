<?php

declare(strict_types=1);

namespace Modules\Campaign\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Campaign\Livewire\CampaignManager;
use Modules\Campaign\Models\Campaign;
use Modules\Campaign\Policies\CampaignPolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CampaignServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Campaign';

    protected string $nameLower = 'campaign';

    /**
     * @var list<class-string>
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Campaign::class, CampaignPolicy::class);

        Livewire::component('campaign::campaign-manager', CampaignManager::class);
    }
}
