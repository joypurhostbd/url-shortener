<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

use Modules\Analytics\Enums\AnalyticsSubjectType;

final readonly class TrackHitData
{
    public function __construct(
        public AnalyticsSubjectType $subjectType,
        public int $subjectId,
        public ?int $ownerUserId,
        public ?string $ipAddress,
        public ?string $userAgent,
        public ?string $referer,
        public string $occurredAtIso,
    ) {}
}
