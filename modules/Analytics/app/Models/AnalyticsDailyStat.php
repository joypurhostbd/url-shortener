<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Analytics\Enums\AnalyticsSubjectType;

/**
 * Pre-aggregated daily analytics rollup table.
 *
 * @property int $id
 * @property AnalyticsSubjectType $subject_type
 * @property int $subject_id
 * @property string $stat_date
 * @property int $total_hits
 * @property int $unique_hits
 * @property int $bot_hits
 */
#[Table('analytics_daily_stats')]
#[Fillable([
    'subject_type',
    'subject_id',
    'stat_date',
    'total_hits',
    'unique_hits',
    'bot_hits',
])]
class AnalyticsDailyStat extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subject_type' => AnalyticsSubjectType::class,
            'subject_id' => 'integer',
            'total_hits' => 'integer',
            'unique_hits' => 'integer',
            'bot_hits' => 'integer',
        ];
    }
}
