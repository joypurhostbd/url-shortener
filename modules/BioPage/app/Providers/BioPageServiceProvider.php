<?php

declare(strict_types=1);

namespace Modules\BioPage\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Analytics\Contracts\SubjectAuthorizer;
use Modules\Analytics\Enums\AnalyticsSubjectType;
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
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(BioPage::class, BioPagePolicy::class);

        $this->app->make(SubjectAuthorizer::class)->register(
            AnalyticsSubjectType::BioPage,
            static function (User $user, int $subjectId): bool {
                $bioPage = BioPage::query()->find($subjectId);

                return $bioPage instanceof BioPage && Gate::forUser($user)->allows('view', $bioPage);
            },
        );

        Livewire::component('biopage::bio-page-manager', BioPageManager::class);
        Livewire::component('biopage::bio-page-editor', BioPageEditor::class);
    }
}
