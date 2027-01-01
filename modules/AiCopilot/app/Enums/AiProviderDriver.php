<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Enums;

enum AiProviderDriver: string
{
    case OpenAi = 'openai';
    case Gemini = 'gemini';
    case Claude = 'claude';

    public function label(): string
    {
        return match ($this) {
            self::OpenAi => 'OpenAI',
            self::Gemini => 'Google Gemini',
            self::Claude => 'Anthropic Claude',
        };
    }
}
