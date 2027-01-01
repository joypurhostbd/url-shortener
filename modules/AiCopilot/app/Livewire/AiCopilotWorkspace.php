<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\AiCopilot\Actions\GenerateBioDraftAction;
use Modules\AiCopilot\Actions\GenerateClickInsightsAction;
use Modules\AiCopilot\Actions\GenerateSlugSuggestionsAction;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\AiCopilot\Models\AiUsageLog;
use Modules\AiCopilot\Services\AiCreditMeter;
use Modules\AiCopilot\Services\AiProviderManager;
use Modules\Link\Contracts\LinkRepository;

class AiCopilotWorkspace extends Component
{
    public string $provider = '';

    public string $slug_url = '';

    public string $slug_context = '';

    public string $bio_brand = '';

    public string $bio_niche = '';

    public string $insight_link_public_id = '';

    /** @var list<string> */
    public array $slugResults = [];

    public ?string $bioResult = null;

    public ?string $insightResult = null;

    public ?string $errorMessage = null;

    public function generateSlugs(GenerateSlugSuggestionsAction $action): void
    {
        $this->errorMessage = null;
        $this->validate(['slug_url' => ['required', 'url', 'max:2048']]);

        $res = $action->execute(
            user: $this->authenticatedUser(),
            destinationUrl: $this->slug_url,
            context: $this->slug_context !== '' ? $this->slug_context : null,
            provider: AiProviderDriver::tryFrom($this->provider),
        );

        $this->slugResults = $res['slugs'];
    }

    public function generateBio(GenerateBioDraftAction $action): void
    {
        $this->errorMessage = null;
        $this->validate([
            'bio_brand' => ['required', 'string', 'max:120'],
            'bio_niche' => ['required', 'string', 'max:255'],
        ]);

        $res = $action->execute(
            user: $this->authenticatedUser(),
            brandName: $this->bio_brand,
            niche: $this->bio_niche,
            provider: AiProviderDriver::tryFrom($this->provider),
        );

        $this->bioResult = $res['content'];
    }

    public function generateInsights(GenerateClickInsightsAction $action): void
    {
        $this->errorMessage = null;
        $this->validate(['insight_link_public_id' => ['required', 'string']]);

        $res = $action->execute(
            user: $this->authenticatedUser(),
            linkPublicId: $this->insight_link_public_id,
            days: 30,
            provider: AiProviderDriver::tryFrom($this->provider),
        );

        $this->insightResult = $res['insights'];
    }

    public function render(
        AiCreditMeter $meter,
        AiProviderManager $providers,
        LinkRepository $links,
    ): View {
        $user = $this->authenticatedUser();

        return view('ai-copilot::livewire.ai-copilot-workspace', [
            'balance' => $meter->balanceFor($user),
            'configuredDrivers' => $providers->configuredDrivers(),
            'userLinks' => $links->forUserOrWorkspace($user->id, null, 50),
            'recentLogs' => AiUsageLog::query()->where('user_id', $user->id)->latest('id')->limit(10)->get(),
        ]);
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
