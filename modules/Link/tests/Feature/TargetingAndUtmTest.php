<?php

use App\Models\User;
use Modules\Analytics\Contracts\GeoIpResolver;
use Modules\Analytics\Contracts\UserAgentParser;
use Modules\Analytics\Data\DeviceInfoData;
use Modules\Analytics\Data\GeoLocationData;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\TargetingRuleData;
use Modules\Link\Enums\TargetingRuleType;
use Modules\Link\Services\UrlParameterMerger;

beforeEach(function (): void {
    $this->seed(SystemDomainSeeder::class);
});

it('merges UTM and custom parameters while preserving existing query strings and fragments', function (): void {
    $merger = new UrlParameterMerger;

    $merged = $merger->merge('https://example.org/pricing?plan=vps#faq', [
        'utm_source' => 'facebook',
        'utm_medium' => 'cpc',
        'aff' => 'joypur10',
    ]);

    expect($merged)->toBe('https://example.org/pricing?plan=vps&utm_source=facebook&utm_medium=cpc&aff=joypur10#faq');
});

it('evaluates Geo Country+State, Country fallback, Device targeting, UTMs, and feature-flag overrides', function (): void {
    $user = User::factory()->create();

    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/global',
        userId: $user->id,
        customSlug: 'smart-target',
        customParams: [
            'utm_source' => 'jph',
            'utm_campaign' => 'q1',
        ],
        targetingRules: [
            new TargetingRuleData(
                ruleType: TargetingRuleType::Geo,
                destinationUrl: 'https://example.org/bd-dhaka',
                countryCode: 'BD',
                region: 'Dhaka',
                priority: 1,
            ),
            new TargetingRuleData(
                ruleType: TargetingRuleType::Geo,
                destinationUrl: 'https://example.org/bd-general',
                countryCode: 'BD',
                region: null,
                priority: 2,
            ),
            new TargetingRuleData(
                ruleType: TargetingRuleType::Device,
                destinationUrl: 'https://example.org/mobile-app',
                deviceType: 'mobile',
                priority: 3,
            ),
        ],
    ));

    // 1. Country + State exact match
    app()->instance(GeoIpResolver::class, new class implements GeoIpResolver
    {
        public function resolve(?string $ipAddress): GeoLocationData
        {
            return new GeoLocationData('BD', 'Dhaka', 'Dhaka');
        }
    });
    $this->get('/'.$link->slug)
        ->assertRedirect('https://example.org/bd-dhaka?utm_source=jph&utm_campaign=q1');

    // 2. Country fallback (different state)
    app()->instance(GeoIpResolver::class, new class implements GeoIpResolver
    {
        public function resolve(?string $ipAddress): GeoLocationData
        {
            return new GeoLocationData('BD', 'Chattogram', 'Chattogram');
        }
    });
    $this->get('/'.$link->slug)
        ->assertRedirect('https://example.org/bd-general?utm_source=jph&utm_campaign=q1');

    // 3. Unmatched country falls through to Device rule (mobile)
    app()->instance(GeoIpResolver::class, new class implements GeoIpResolver
    {
        public function resolve(?string $ipAddress): GeoLocationData
        {
            return new GeoLocationData('US', 'Texas', 'Austin');
        }
    });
    app()->instance(UserAgentParser::class, new class implements UserAgentParser
    {
        public function parse(?string $userAgent): DeviceInfoData
        {
            return new DeviceInfoData(false, 'mobile', 'iOS', 'Safari');
        }
    });
    $this->get('/'.$link->slug)
        ->assertRedirect('https://example.org/mobile-app?utm_source=jph&utm_campaign=q1');

    // 4. Disabling DeviceTargeting falls back to default URL + UTMs
    app(FeatureManager::class)->disable(Feature::DeviceTargeting);
    $this->get('/'.$link->slug)
        ->assertRedirect('https://example.org/global?utm_source=jph&utm_campaign=q1');
});
