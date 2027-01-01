<?php

declare(strict_types=1);

namespace Modules\Link\Data;

use Carbon\CarbonInterface;
use Modules\Link\Enums\RedirectType;

final readonly class CreateLinkData
{
    public function __construct(
        public string $originalUrl,
        public ?int $userId = null,
        public ?int $domainId = null,
        public ?string $customSlug = null,
        public ?string $title = null,
        public RedirectType $redirectType = RedirectType::Temporary,
        public ?string $password = null,
        public ?CarbonInterface $expiresAt = null,
        public ?int $maxClicks = null,
        public ?string $anonymousTokenHash = null,
        public ?string $captchaToken = null,
        public ?string $remoteIp = null,
    ) {}
}
