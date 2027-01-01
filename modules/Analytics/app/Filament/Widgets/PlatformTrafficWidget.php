<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Analytics\Contracts\AnalyticsReader;

class PlatformTrafficWidget extends StatsOverviewWidget
{
    protected ?string $heading = 'Platform Traffic (Last 7 Days)';

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        /** @var AnalyticsReader $reader */
        $reader = app(AnalyticsReader::class);
        $totals = $reader->platformTotals(7);

        return [
            Stat::make('Human Hits (7d)', number_format($totals['total_hits']))
                ->description('Links, QR scans, and Bio views')
                ->color('primary'),
            Stat::make('Unique Visitors (7d)', number_format($totals['unique_hits']))
                ->description('Privacy-hashed daily uniques')
                ->color('success'),
            Stat::make('Filtered Bot Traffic (7d)', number_format($totals['bot_hits']))
                ->description('Excluded from human metrics')
                ->color('gray'),
        ];
    }
}
