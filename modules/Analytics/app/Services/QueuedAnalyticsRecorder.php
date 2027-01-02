<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Jobs\RecordAnalyticsHitJob;

final class QueuedAnalyticsRecorder implements AnalyticsRecorder
{
    public function record(TrackHitData $hit): void
    {
        $mode = strtolower(trim((string) config('analytics.recording_mode', 'after_response')));

        if ($mode === 'sync' || config('queue.default') === 'sync') {
            RecordAnalyticsHitJob::dispatchSync($hit);

            return;
        }

        if ($mode === 'queue') {
            RecordAnalyticsHitJob::dispatch($hit);

            return;
        }

        RecordAnalyticsHitJob::dispatchAfterResponse($hit);
    }
}
