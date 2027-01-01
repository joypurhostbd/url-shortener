<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Contracts;

use Modules\AiCopilot\Data\AiCompletionData;
use Modules\AiCopilot\Enums\AiProviderDriver;

interface AiTextProvider
{
    public function driver(): AiProviderDriver;

    public function isConfigured(): bool;

    public function complete(string $systemPrompt, string $userPrompt): AiCompletionData;
}
