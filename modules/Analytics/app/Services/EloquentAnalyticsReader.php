<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Data\AnalyticsSummaryData;
use Modules\Analytics\Data\BreakdownItem;
use Modules\Analytics\Data\DailyStatPoint;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Analytics\Models\AnalyticsDailyStat;
use Modules\Analytics\Models\AnalyticsHit;

final class EloquentAnalyticsReader implements AnalyticsReader
{
    public function summary(AnalyticsSubjectType $subjectType, int $subjectId, int $days = 30): AnalyticsSummaryData
    {
        $windowDays = max(1, min(365, $days));
        $startDate = now()->subDays($windowDays - 1)->startOfDay();

        $dailyRows = AnalyticsDailyStat::query()
            ->where('subject_type', $subjectType->value)
            ->where('subject_id', $subjectId)
            ->where('stat_date', '>=', $startDate->toDateString())
            ->orderBy('stat_date')
            ->get();

        $byDate = [];
        $totalHits = 0;
        $uniqueHits = 0;
        $botHits = 0;

        foreach ($dailyRows as $row) {
            $dateKey = substr($row->stat_date, 0, 10);
            $byDate[$dateKey] = new DailyStatPoint(
                date: $dateKey,
                totalHits: $row->total_hits,
                uniqueHits: $row->unique_hits,
                botHits: $row->bot_hits,
            );
            $totalHits += $row->total_hits;
            $uniqueHits += $row->unique_hits;
            $botHits += $row->bot_hits;
        }

        $series = [];
        for ($i = $windowDays - 1; $i >= 0; $i--) {
            $dateKey = Carbon::now()->subDays($i)->toDateString();
            $series[] = $byDate[$dateKey] ?? new DailyStatPoint($dateKey, 0, 0, 0);
        }

        return new AnalyticsSummaryData(
            totalHits: $totalHits,
            uniqueHits: $uniqueHits,
            botHits: $botHits,
            dailySeries: $series,
            topCountries: $this->topBreakdown($subjectType, $subjectId, $startDate, 'country_code', 'Unknown'),
            topDevices: $this->topBreakdown($subjectType, $subjectId, $startDate, 'device_type', 'Unknown'),
            topBrowsers: $this->topBreakdown($subjectType, $subjectId, $startDate, 'browser_name', 'Unknown'),
            topOs: $this->topBreakdown($subjectType, $subjectId, $startDate, 'os_name', 'Unknown'),
            topReferrers: $this->topBreakdown($subjectType, $subjectId, $startDate, 'referer_host', 'Direct'),
        );
    }

    /**
     * @return iterable<int, array<string, scalar|null>>
     */
    public function exportRows(AnalyticsSubjectType $subjectType, int $subjectId, int $days = 30, int $limit = 50000): iterable
    {
        $startDate = now()->subDays(max(1, min(365, $days)) - 1)->startOfDay();

        $rows = AnalyticsHit::query()
            ->where('subject_type', $subjectType->value)
            ->where('subject_id', $subjectId)
            ->where('clicked_at', '>=', $startDate)
            ->orderByDesc('clicked_at')
            ->limit($limit)
            ->get([
                'clicked_at',
                'is_bot',
                'country_code',
                'region',
                'city',
                'device_type',
                'os_name',
                'browser_name',
                'referer_host',
            ]);

        $export = [];

        foreach ($rows as $row) {
            $export[] = [
                'timestamp' => $row->clicked_at->toIso8601String(),
                'is_bot' => $row->is_bot ? 'yes' : 'no',
                'country' => $row->country_code ?? 'Unknown',
                'region' => $row->region ?? '',
                'city' => $row->city ?? '',
                'device' => $row->device_type ?? 'Unknown',
                'os' => $row->os_name ?? 'Unknown',
                'browser' => $row->browser_name ?? 'Unknown',
                'referrer' => $row->referer_host ?? 'Direct',
            ];
        }

        return $export;
    }

    /**
     * @return array{total_hits: int, unique_hits: int, bot_hits: int}
     */
    public function platformTotals(int $days = 7): array
    {
        $startDate = now()->subDays(max(1, $days) - 1)->toDateString();

        $row = AnalyticsDailyStat::query()
            ->where('stat_date', '>=', $startDate)
            ->selectRaw('COALESCE(SUM(total_hits), 0) as total_hits, COALESCE(SUM(unique_hits), 0) as unique_hits, COALESCE(SUM(bot_hits), 0) as bot_hits')
            ->first();

        return [
            'total_hits' => $row !== null ? (int) $row->getAttribute('total_hits') : 0,
            'unique_hits' => $row !== null ? (int) $row->getAttribute('unique_hits') : 0,
            'bot_hits' => $row !== null ? (int) $row->getAttribute('bot_hits') : 0,
        ];
    }

    /**
     * @return list<BreakdownItem>
     */
    private function topBreakdown(
        AnalyticsSubjectType $subjectType,
        int $subjectId,
        CarbonInterface $startDate,
        string $column,
        string $fallbackLabel,
    ): array {
        $rows = AnalyticsHit::query()
            ->where('subject_type', $subjectType->value)
            ->where('subject_id', $subjectId)
            ->where('is_bot', false)
            ->where('clicked_at', '>=', $startDate)
            ->select([$column, DB::raw('COUNT(*) as aggregate_count')])
            ->groupBy($column)
            ->orderByDesc('aggregate_count')
            ->limit(8)
            ->get();

        $items = [];

        foreach ($rows as $row) {
            $raw = $row->getAttribute($column);
            $label = is_string($raw) && trim($raw) !== '' ? $raw : $fallbackLabel;
            $items[] = new BreakdownItem(
                label: $label,
                count: (int) $row->getAttribute('aggregate_count'),
            );
        }

        return $items;
    }
}
