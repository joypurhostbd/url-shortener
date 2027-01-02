<?php

declare(strict_types=1);

namespace Modules\Link\Listeners;

use Modules\Link\Events\LinkClicked;
use Modules\Link\Jobs\IncrementLinkClickCountJob;

final class IncrementLinkClickCount
{
    public function handle(LinkClicked $event): void
    {
        $mode = strtolower(trim((string) config('link.click_count_mode', 'after_response')));

        if ($mode === 'sync' || config('queue.default') === 'sync') {
            IncrementLinkClickCountJob::dispatchSync($event->linkId);

            return;
        }

        if ($mode === 'queue') {
            IncrementLinkClickCountJob::dispatch($event->linkId);

            return;
        }

        IncrementLinkClickCountJob::dispatchAfterResponse($event->linkId);
    }
}
