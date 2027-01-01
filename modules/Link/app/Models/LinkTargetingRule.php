<?php

declare(strict_types=1);

namespace Modules\Link\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Link\Data\TargetingRuleData;
use Modules\Link\Enums\TargetingRuleType;

/**
 * @property int $id
 * @property int $link_id
 * @property TargetingRuleType $rule_type
 * @property string|null $country_code
 * @property string|null $region
 * @property string|null $device_type
 * @property string $destination_url
 * @property int $priority
 */
#[Table('link_targeting_rules')]
#[Fillable(['link_id', 'rule_type', 'country_code', 'region', 'device_type', 'destination_url', 'priority'])]
class LinkTargetingRule extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'link_id' => 'integer',
            'rule_type' => TargetingRuleType::class,
            'priority' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Link, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class, 'link_id');
    }

    public function toData(): TargetingRuleData
    {
        return new TargetingRuleData(
            ruleType: $this->rule_type,
            destinationUrl: $this->destination_url,
            countryCode: $this->country_code,
            region: $this->region,
            deviceType: $this->device_type,
            priority: $this->priority,
        );
    }
}
