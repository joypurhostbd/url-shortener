<?php

declare(strict_types=1);

namespace Modules\Campaign\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Analytics\Contracts\SubjectAuthorizer;
use Modules\Analytics\Enums\AnalyticsSubjectType;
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
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Campaign::class, CampaignPolicy::class);

        $this->app->make(SubjectAuthorizer::class)->register(
            AnalyticsSubjectType::Campaign,
            static function (User $user, int $subjectId): bool {
                $campaign = Campaign::query()->find($subjectId);

                return $campaign instanceof Campaign && Gate::forUser($user)->allows('view', $campaign);
            },
        );

        Livewire::component('campaign::campaign-manager', CampaignManager::class);
    }
}
