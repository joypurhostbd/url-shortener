<?php

declare(strict_types=1);

namespace Modules\Moderation\Contracts;

use Modules\Moderation\Data\UrlValidationResult;

interface UrlSafetyChecker
{
    public function check(string $url): UrlValidationResult;

    public function invalidateCache(): void;
}
