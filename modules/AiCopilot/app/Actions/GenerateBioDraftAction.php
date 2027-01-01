<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Actions;

use App\Models\User;
use Modules\AiCopilot\Enums\AiFeature;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\AiCopilot\Services\AiCreditMeter;

final class GenerateBioDraftAction
{
    public function __construct(
        private readonly AiCreditMeter $meter,
    ) {}

    /**
     * @return array{content: string, provider: string, model: string, credits_cost: int}
     */
    public function execute(
        User $user,
        string $brandName,
        string $niche,
        ?AiProviderDriver $provider = null,
        ?int $workspaceId = null,
    ): array {
        $systemPrompt = 'You are a conversion copywriter. Draft a concise Link-in-Bio profile headline, short bio paragraph (max 2 sentences), and 4 suggested CTA button labels.';
        $userPrompt = "Brand/Person: {$brandName}\nNiche/Offer: {$niche}";

        $result = $this->meter->executeMetered(
            user: $user,
            feature: AiFeature::BioGenerator,
            systemPrompt: $systemPrompt,
            userPrompt: $userPrompt,
            promptSummary: "Bio draft for {$brandName}",
            preferredProvider: $provider,
            workspaceId: $workspaceId,
        );

        return [
            'content' => $result['completion']->content,
            'provider' => $result['completion']->provider->label(),
            'model' => $result['completion']->model,
            'credits_cost' => $result['log']->credits_cost,
        ];
    }
}
