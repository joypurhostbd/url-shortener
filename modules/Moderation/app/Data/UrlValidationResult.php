<?php

declare(strict_types=1);

namespace Modules\Moderation\Data;

final readonly class UrlValidationResult
{
    public function __construct(
        public bool $allowed,
        public ?string $reason = null,
        public ?string $matchedRuleType = null,
    ) {}

    public static function allow(): self
    {
        return new self(allowed: true);
    }

    public static function block(string $reason, ?string $matchedRuleType = null): self
    {
        return new self(
            allowed: false,
            reason: $reason,
            matchedRuleType: $matchedRuleType,
        );
    }
}
