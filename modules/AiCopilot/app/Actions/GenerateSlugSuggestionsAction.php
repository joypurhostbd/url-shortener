<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Actions;

use App\Models\User;
use Modules\AiCopilot\Enums\AiFeature;
use Modules\AiCopilot\Enums\AiProviderDriver;
use Modules\AiCopilot\Services\AiCreditMeter;

final class GenerateSlugSuggestionsAction
{
    public function __construct(
        private readonly AiCreditMeter $meter,
    ) {}

    /**
     * @return array{slugs: list<string>, provider: string, model: string, credits_cost: int}
     */
    public function execute(
        User $user,
        string $destinationUrl,
        ?string $context = null,
        ?AiProviderDriver $provider = null,
        ?int $workspaceId = null,
    ): array {
        $systemPrompt = 'You generate concise, memorable, SEO-friendly URL shortener slugs (lowercase letters, digits, hyphens only, 4-24 chars). Return exactly 5 slugs separated by newlines with no numbering or commentary.';
        $userPrompt = "Destination URL: {$destinationUrl}".($context ? "\nContext: {$context}" : '');

        $result = $this->meter->executeMetered(
            user: $user,
            feature: AiFeature::SlugSuggestions,
            systemPrompt: $systemPrompt,
            userPrompt: $userPrompt,
            promptSummary: "Slugs for {$destinationUrl}",
            preferredProvider: $provider,
            workspaceId: $workspaceId,
        );

        $lines = preg_split('/[\r\n,]+/', $result['completion']->content) ?: [];
        $slugs = [];

        foreach ($lines as $line) {
            $clean = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', $line), '-'));
            if (strlen($clean) >= 2 && strlen($clean) <= 64 && ! in_array($clean, $slugs, true)) {
                $slugs[] = $clean;
            }
            if (count($slugs) >= 5) {
                break;
            }
        }

        return [
            'slugs' => $slugs,
            'provider' => $result['completion']->provider->label(),
            'model' => $result['completion']->model,
            'credits_cost' => $result['log']->credits_cost,
        ];
    }
}
