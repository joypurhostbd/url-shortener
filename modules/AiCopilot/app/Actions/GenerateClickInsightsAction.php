<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\AiCopilot\Enums\AiFeature;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\AiCopilot\Services\AiCreditMeter;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Link\Contracts\LinkRepository;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class GenerateClickInsightsAction
{
    public function __construct(
        private readonly AiCreditMeter $meter,
        private readonly LinkRepository $links,
        private readonly AnalyticsReader $analytics,
        private readonly WorkspaceContext $workspaces,
    ) {}

    /**
     * @return array{insights: string, provider: string, model: string, credits_cost: int}
     */
    public function execute(
        User $user,
        string $linkPublicId,
        int $days = 30,
        ?AiProviderDriver $provider = null,
        ?int $workspaceId = null,
    ): array {
        $link = $this->links->findByPublicId($linkPublicId);

        $canAccess = $link !== null && (
            $user->hasAnyRole(RoleName::adminPanelRoles())
            || $link->userId === $user->id
            || ($link->workspaceId !== null && $this->workspaces->canPerform($user, $link->workspaceId, WorkspacePermission::View))
        );

        if (! $canAccess) {
            throw ValidationException::withMessages(['link' => 'Short link not found or inaccessible.']);
        }

        $summary = $this->analytics->summary(AnalyticsSubjectType::Link, $link->id, max(1, min(90, $days)));

        $statsJson = json_encode([
            'slug' => $link->slug,
            'days' => $days,
            'total_clicks' => $summary->totalHits,
            'unique_clicks' => $summary->uniqueHits,
            'top_countries' => $summary->topCountries,
            'top_referrers' => $summary->topReferrers,
            'top_devices' => $summary->topDevices,
        ], JSON_THROW_ON_ERROR);

        $systemPrompt = 'You are a growth analytics advisor. Provide 3 concise, actionable bullet-point insights based strictly on the provided click metrics JSON.';
        $userPrompt = "Analyze these link metrics:\n{$statsJson}";

        $result = $this->meter->executeMetered(
            user: $user,
            feature: AiFeature::ClickInsights,
            systemPrompt: $systemPrompt,
            userPrompt: $userPrompt,
            promptSummary: "Click insights for /{$link->slug} ({$days}d)",
            preferredProvider: $provider,
            workspaceId: $workspaceId,
        );

        return [
            'insights' => $result['completion']->content,
            'provider' => $result['completion']->provider->label(),
            'model' => $result['completion']->model,
            'credits_cost' => $result['log']->credits_cost,
        ];
    }
}
