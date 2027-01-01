<?php

declare(strict_types=1);

namespace Modules\Billing\Data;

use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;

final readonly class PlanData
{
    /**
     * @param  array<string, int|null>  $limits
     * @param  array<string, bool>  $features
     */
    public function __construct(
        public int $id,
        public string $publicId,
        public string $slug,
        public string $name,
        public ?string $description,
        public string $currency,
        public int $priceMonthlyMinor,
        public int $priceYearlyMinor,
        public ?int $priceMonthlyUsdMinor,
        public ?int $priceYearlyUsdMinor,
        public int $trialDays,
        public bool $isDefault,
        public bool $isFeatured,
        public bool $isActive,
        public array $limits,
        public array $features,
    ) {}

    public function quotaLimit(PlanQuota $quota): ?int
    {
        if (! array_key_exists($quota->value, $this->limits)) {
            return null;
        }

        $value = $this->limits[$quota->value];

        return $value !== null && $value >= 0 ? $value : null;
    }

    public function allowsFeature(PlanFeature $feature): bool
    {
        return (bool) ($this->features[$feature->value] ?? false);
    }
}
