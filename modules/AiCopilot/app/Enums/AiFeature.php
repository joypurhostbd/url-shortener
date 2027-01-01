<?php

declare(strict_types=1);

namespace Modules\AiCopilot\Enums;

enum AiFeature: string
{
    case SlugSuggestions = 'slug_suggestions';
    case BioGenerator = 'bio_generator';
    case ClickInsights = 'click_insights';

    public function label(): string
    {
        return match ($this) {
            self::SlugSuggestions => 'Smart Slug Suggestions',
            self::BioGenerator => 'Bio Page Generator',
            self::ClickInsights => 'Click Analytics Insights',
        };
    }

    public function defaultCost(): int
    {
        return match ($this) {
            self::SlugSuggestions => 1,
            self::BioGenerator => 3,
            self::ClickInsights => 2,
        };
    }
}
