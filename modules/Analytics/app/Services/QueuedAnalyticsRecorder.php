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
        RecordAnalyticsHitJob::dispatch($hit);
    }
}
