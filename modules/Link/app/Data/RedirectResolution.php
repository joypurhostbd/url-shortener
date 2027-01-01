<?php

declare(strict_types=1);

namespace Modules\Link\Data;

use Modules\Link\Enums\RedirectOutcome;

final readonly class RedirectResolution
{
    public function __construct(
        public RedirectOutcome $outcome,
        public ?LinkData $link = null,
        public ?string $targetUrl = null,
        public int $httpStatus = 302,
    ) {}
}
