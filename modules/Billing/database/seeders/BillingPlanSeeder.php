<?php

declare(strict_types=1);

namespace Modules\Billing\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Billing\Models\Plan;

final class BillingPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'slug' => 'free',
                'name' => 'Free Starter',
                'description' => 'Essential URL shortening, QR codes, and Bio Profile for personal use.',
                'currency' => 'BDT',
                'price_monthly_minor' => 0,
                'price_yearly_minor' => 0,
                'price_monthly_usd_minor' => 0,
                'price_yearly_usd_minor' => 0,
                'trial_days' => 0,
                'is_default' => true,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 1,
                'limits' => [
                    PlanQuota::Links->value => 50,
                    PlanQuota::QrCodes->value => 15,
                    PlanQuota::BioPages->value => 2,
                    PlanQuota::CustomDomains->value => 0,
                    PlanQuota::Campaigns->value => 2,
                    PlanQuota::Pixels->value => 2,
                    PlanQuota::SplashPages->value => 2,
                    PlanQuota::TeamMembers->value => 1,
                    PlanQuota::MonthlyAiCredits->value => 25,
                ],
                'features' => [
                    PlanFeature::CustomDomains->value => false,
                    PlanFeature::GeoTargeting->value => false,
                    PlanFeature::DeviceTargeting->value => true,
                    PlanFeature::SplashPages->value => true,
                    PlanFeature::Pixels->value => true,
                    PlanFeature::TeamWorkspaces->value => false,
                    PlanFeature::Campaigns->value => true,
                    PlanFeature::ApiAccess->value => false,
                    PlanFeature::AiCopilot->value => true,
                ],
            ],
            [
                'slug' => 'pro',
                'name' => 'Pro Growth',
                'description' => 'Custom domains, geo/device targeting, campaigns, tracking pixels, and team collaboration.',
                'currency' => 'BDT',
                'price_monthly_minor' => 99900,
                'price_yearly_minor' => 999000,
                'price_monthly_usd_minor' => 900,
                'price_yearly_usd_minor' => 9000,
                'trial_days' => 7,
                'is_default' => false,
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 2,
                'limits' => [
                    PlanQuota::Links->value => 2500,
                    PlanQuota::QrCodes->value => 500,
                    PlanQuota::BioPages->value => 20,
                    PlanQuota::CustomDomains->value => 5,
                    PlanQuota::Campaigns->value => 50,
                    PlanQuota::Pixels->value => 25,
                    PlanQuota::SplashPages->value => 25,
                    PlanQuota::TeamMembers->value => 10,
                    PlanQuota::MonthlyAiCredits->value => 500,
                ],
                'features' => [
                    PlanFeature::CustomDomains->value => true,
                    PlanFeature::GeoTargeting->value => true,
                    PlanFeature::DeviceTargeting->value => true,
                    PlanFeature::SplashPages->value => true,
                    PlanFeature::Pixels->value => true,
                    PlanFeature::TeamWorkspaces->value => true,
                    PlanFeature::Campaigns->value => true,
                    PlanFeature::ApiAccess->value => true,
                    PlanFeature::AiCopilot->value => true,
                ],
            ],
            [
                'slug' => 'business',
                'name' => 'Business Unlimited',
                'description' => 'High-scale workspaces, unlimited links/QR/bio pages, API access, and priority support.',
                'currency' => 'BDT',
                'price_monthly_minor' => 299900,
                'price_yearly_minor' => 2999000,
                'price_monthly_usd_minor' => 2900,
                'price_yearly_usd_minor' => 29000,
                'trial_days' => 14,
                'is_default' => false,
                'is_featured' => false,
                'is_active' => true,
                'sort_order' => 3,
                'limits' => [
                    PlanQuota::Links->value => null,
                    PlanQuota::QrCodes->value => null,
                    PlanQuota::BioPages->value => null,
                    PlanQuota::CustomDomains->value => 50,
                    PlanQuota::Campaigns->value => null,
                    PlanQuota::Pixels->value => null,
                    PlanQuota::SplashPages->value => null,
                    PlanQuota::TeamMembers->value => 50,
                    PlanQuota::MonthlyAiCredits->value => 5000,
                ],
                'features' => [
                    PlanFeature::CustomDomains->value => true,
                    PlanFeature::GeoTargeting->value => true,
                    PlanFeature::DeviceTargeting->value => true,
                    PlanFeature::SplashPages->value => true,
                    PlanFeature::Pixels->value => true,
                    PlanFeature::TeamWorkspaces->value => true,
                    PlanFeature::Campaigns->value => true,
                    PlanFeature::ApiAccess->value => true,
                    PlanFeature::AiCopilot->value => true,
                ],
            ],
        ];

        foreach ($plans as $attributes) {
            Plan::query()->updateOrCreate(
                ['slug' => $attributes['slug']],
                $attributes,
            );
        }
    }
}
