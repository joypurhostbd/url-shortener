<?php

declare(strict_types=1);

namespace Modules\Link\Data;

use Modules\Link\Enums\TargetingRuleType;

final readonly class TargetingRuleData
{
    public function __construct(
        public TargetingRuleType $ruleType,
        public string $destinationUrl,
        public ?string $countryCode = null,
        public ?string $region = null,
        public ?string $deviceType = null,
        public int $priority = 0,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'rule_type' => $this->ruleType->value,
            'destination_url' => $this->destinationUrl,
            'country_code' => $this->countryCode,
            'region' => $this->region,
            'device_type' => $this->deviceType,
            'priority' => $this->priority,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            ruleType: TargetingRuleType::from((string) $data['rule_type']),
            destinationUrl: (string) $data['destination_url'],
            countryCode: isset($data['country_code']) && $data['country_code'] !== '' ? strtoupper((string) $data['country_code']) : null,
            region: isset($data['region']) && $data['region'] !== '' ? (string) $data['region'] : null,
            deviceType: isset($data['device_type']) && $data['device_type'] !== '' ? (string) $data['device_type'] : null,
            priority: (int) ($data['priority'] ?? 0),
        );
    }
}
