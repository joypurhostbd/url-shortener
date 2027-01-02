<?php

declare(strict_types=1);

namespace Modules\Link\Listeners;

use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Events\LinkClicked;

final class RecordLinkAnalyticsHit
{
    public function __construct(
        private readonly AnalyticsRecorder $analytics,
        private readonly LinkRepository $links,
    ) {}

    public function handle(LinkClicked $event): void
    {
        $ownerUserId = $event->ownerUserId;
        if ($ownerUserId === null && $event->slug === null) {
            $ownerUserId = $this->links->findByPublicId($event->linkPublicId)?->userId;
        }

        $this->analytics->record(new TrackHitData(
            subjectType: AnalyticsSubjectType::Link,
            subjectId: $event->linkId,
            ownerUserId: $ownerUserId,
            ipAddress: $event->ipAddress,
            userAgent: $event->userAgent,
            referer: $event->referer,
            occurredAtIso: $event->clickedAtIso,
        ));
    }
}
