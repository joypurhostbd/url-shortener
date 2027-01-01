<?php

declare(strict_types=1);

namespace Modules\BioPage\Providers;

use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\BioPage\Livewire\BioPageEditor;
use Modules\BioPage\Livewire\BioPageManager;
use Modules\BioPage\Models\BioPage;
use Modules\BioPage\Policies\BioPagePolicy;
use Nwidart\Modules\Support\ModuleServiceProvider;

class BioPageServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'BioPage';

    protected string $nameLower = 'biopage';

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

        Gate::policy(BioPage::class, BioPagePolicy::class);

        Livewire::component('biopage::bio-page-manager', BioPageManager::class);
        Livewire::component('biopage::bio-page-editor', BioPageEditor::class);
    }
}
