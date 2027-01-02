<?php

declare(strict_types=1);

namespace Modules\Analytics\Support;

use League\Csv\Writer;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Contracts\CsvExporter;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class CsvExportResponder implements CsvExporter
{
    public function __construct(
        private readonly AnalyticsReader $reader,
    ) {}

    public function download(
        AnalyticsSubjectType $subjectType,
        int $subjectId,
        string $filenamePrefix,
        int $days = 30,
    ): StreamedResponse {
        $safePrefix = preg_replace('/[^A-Za-z0-9_-]/', '-', $filenamePrefix) ?: 'analytics';
        $filename = sprintf('%s-%dd-%s.csv', $safePrefix, $days, now()->format('Y-m-d'));
        $maxRows = (int) config('analytics.export_max_rows', 50000);

        $rows = $this->reader->exportRows($subjectType, $subjectId, $days, $maxRows);

        return response()->streamDownload(static function () use ($rows): void {
            $csv = Writer::from('php://output', 'w');
            $csv->insertOne(['timestamp', 'is_bot', 'country', 'region', 'city', 'device', 'os', 'browser', 'referrer']);

            foreach ($rows as $row) {
                $csv->insertOne([
                    $row['timestamp'] ?? '',
                    $row['is_bot'] ?? 'no',
                    $row['country'] ?? 'Unknown',
                    $row['region'] ?? '',
                    $row['city'] ?? '',
                    $row['device'] ?? 'Unknown',
                    $row['os'] ?? 'Unknown',
                    $row['browser'] ?? 'Unknown',
                    $row['referrer'] ?? 'Direct',
                ]);
            }
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
