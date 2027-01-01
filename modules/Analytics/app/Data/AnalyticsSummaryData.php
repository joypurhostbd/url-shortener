<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

final readonly class AnalyticsSummaryData
{
    /**
     * @param  list<DailyStatPoint>  $dailySeries
     * @param  list<BreakdownItem>  $topCountries
     * @param  list<BreakdownItem>  $topDevices
     * @param  list<BreakdownItem>  $topBrowsers
     * @param  list<BreakdownItem>  $topOs
     * @param  list<BreakdownItem>  $topReferrers
     */
    public function __construct(
        public int $totalHits,
        public int $uniqueHits,
        public int $botHits,
        public array $dailySeries,
        public array $topCountries,
        public array $topDevices,
        public array $topBrowsers,
        public array $topOs,
        public array $topReferrers,
    ) {}
}
