<?php

declare(strict_types=1);

namespace Modules\Link\Data;

use Carbon\CarbonInterface;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;

final readonly class UpdateLinkData
{
    public function __construct(
        public string $originalUrl,
        public ?string $title = null,
        public LinkStatus $status = LinkStatus::Active,
        public RedirectType $redirectType = RedirectType::Temporary,
        public ?string $password = null,
        public bool $clearPassword = false,
        public ?CarbonInterface $expiresAt = null,
        public ?int $maxClicks = null,
    ) {}
}
