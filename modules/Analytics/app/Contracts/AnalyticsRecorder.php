<?php

declare(strict_types=1);

namespace Modules\Analytics\Contracts;

use Modules\Analytics\Data\TrackHitData;

interface AnalyticsRecorder
{
    public function record(TrackHitData $hit): void;
}
