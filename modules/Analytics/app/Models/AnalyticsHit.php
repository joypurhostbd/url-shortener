<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Analytics\Enums\AnalyticsSubjectType;

/**
 * Internal append-only analytics hit model.
 * External modules must interact via Modules\Analytics\Contracts\* only.
 *
 * @property int $id
 * @property AnalyticsSubjectType $subject_type
 * @property int $subject_id
 * @property int|null $owner_user_id
 * @property string $visitor_hash
 * @property bool $is_bot
 * @property string|null $country_code
 * @property string|null $region
 * @property string|null $city
 * @property string|null $device_type
 * @property string|null $os_name
 * @property string|null $browser_name
 * @property string|null $referer_host
 * @property Carbon $clicked_at
 */
#[Table('analytics_hits')]
#[Fillable([
    'subject_type',
    'subject_id',
    'owner_user_id',
    'visitor_hash',
    'is_bot',
    'country_code',
    'region',
    'city',
    'device_type',
    'os_name',
    'browser_name',
    'referer_host',
    'clicked_at',
])]
class AnalyticsHit extends Model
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
            'owner_user_id' => 'integer',
            'is_bot' => 'boolean',
            'clicked_at' => 'datetime',
        ];
    }
}
