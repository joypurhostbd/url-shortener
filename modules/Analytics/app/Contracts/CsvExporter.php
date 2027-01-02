<?php

declare(strict_types=1);

namespace Modules\Analytics\Contracts;

use Modules\Analytics\Enums\AnalyticsSubjectType;
use Symfony\Component\HttpFoundation\StreamedResponse;

interface CsvExporter
{
    public function download(
        AnalyticsSubjectType $subjectType,
        int $subjectId,
        string $filenamePrefix,
        int $days = 30,
    ): StreamedResponse;
}
