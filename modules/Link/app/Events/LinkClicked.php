<?php

declare(strict_types=1);

namespace Modules\Link\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class LinkClicked
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $linkId,
        public readonly string $linkPublicId,
        public readonly int $domainId,
        public readonly ?string $ipAddress,
        public readonly ?string $userAgent,
        public readonly ?string $referer,
        public readonly string $clickedAtIso,
        public readonly ?int $ownerUserId = null,
        public readonly ?int $workspaceId = null,
        public readonly ?string $slug = null,
    ) {}
}
