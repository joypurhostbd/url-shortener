<?php

declare(strict_types=1);

namespace Modules\Analytics\Contracts;

use Modules\Analytics\Data\AnalyticsSummaryData;
use Modules\Analytics\Enums\AnalyticsSubjectType;

interface AnalyticsReader
{
    public function summary(AnalyticsSubjectType $subjectType, int $subjectId, int $days = 30): AnalyticsSummaryData;

    /**
     * @return iterable<int, array<string, scalar|null>>
     */
    public function exportRows(AnalyticsSubjectType $subjectType, int $subjectId, int $days = 30, int $limit = 50000): iterable;

    /**
     * Global hit totals across all subjects for the given window (used by admin widget).
     *
     * @return array{total_hits: int, unique_hits: int, bot_hits: int}
     */
    public function platformTotals(int $days = 7): array;
}
