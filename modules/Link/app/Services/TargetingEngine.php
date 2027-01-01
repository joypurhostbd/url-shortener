<?php

declare(strict_types=1);

namespace Modules\Link\Services;

use Modules\Analytics\Contracts\GeoIpResolver;
use Modules\Analytics\Contracts\UserAgentParser;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Link\Data\TargetingRuleData;
use Modules\Link\Enums\TargetingRuleType;

final class TargetingEngine
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly GeoIpResolver $geoIp,
        private readonly UserAgentParser $uaParser,
    ) {}

    /**
     * Evaluate Geo (Country + State, then Country) and Device targeting rules.
     *
     * @param  list<TargetingRuleData>  $rules
     */
    public function resolveDestination(
        string $defaultUrl,
        array $rules,
        ?string $ipAddress,
        ?string $userAgent,
    ): string {
        if ($rules === []) {
            return $defaultUrl;
        }

        $geoRules = array_values(array_filter(
            $rules,
            static fn (TargetingRuleData $r): bool => $r->ruleType === TargetingRuleType::Geo,
        ));

        if ($geoRules !== [] && $this->features->enabled(Feature::GeoTargeting)) {
            $geo = $this->geoIp->resolve($ipAddress);
            $country = $geo->countryCode !== null ? strtoupper($geo->countryCode) : null;
            $region = $geo->region !== null ? strtolower(trim($geo->region)) : null;

            if ($country !== null) {
                // 1. Exact Country + State/Region match takes highest priority
                if ($region !== null && $region !== '') {
                    foreach ($geoRules as $rule) {
                        if (
                            $rule->countryCode !== null
                            && strtoupper($rule->countryCode) === $country
                            && $rule->region !== null
                            && strtolower(trim($rule->region)) === $region
                        ) {
                            return $rule->destinationUrl;
                        }
                    }
                }

                // 2. Country-level match
                foreach ($geoRules as $rule) {
                    if (
                        $rule->countryCode !== null
                        && strtoupper($rule->countryCode) === $country
                        && ($rule->region === null || trim($rule->region) === '')
                    ) {
                        return $rule->destinationUrl;
                    }
                }
            }
        }

        $deviceRules = array_values(array_filter(
            $rules,
            static fn (TargetingRuleData $r): bool => $r->ruleType === TargetingRuleType::Device,
        ));

        if ($deviceRules !== [] && $this->features->enabled(Feature::DeviceTargeting)) {
            $device = $this->uaParser->parse($userAgent);
            $detected = strtolower($device->deviceType);

            foreach ($deviceRules as $rule) {
                if ($rule->deviceType !== null && strtolower(trim($rule->deviceType)) === $detected) {
                    return $rule->destinationUrl;
                }
            }
        }

        return $defaultUrl;
    }
}
