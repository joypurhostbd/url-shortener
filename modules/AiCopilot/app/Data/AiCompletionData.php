<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Data;

use Modules\AiCopilot\Enums\AiProviderDriver;

final readonly class AiCompletionData
{
    public function __construct(
        public AiProviderDriver $provider,
        public string $model,
        public string $content,
        public int $durationMs,
    ) {}
}
