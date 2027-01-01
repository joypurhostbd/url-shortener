<?php

declare(strict_types=1);

namespace Modules\Billing\Enums;

enum PlanQuota: string
{
    case Links = 'max_links';
    case QrCodes = 'max_qr_codes';
    case BioPages = 'max_bio_pages';
    case CustomDomains = 'max_custom_domains';
    case Campaigns = 'max_campaigns';
    case Pixels = 'max_pixels';
    case SplashPages = 'max_splash_pages';
    case TeamMembers = 'max_team_members';
    case MonthlyAiCredits = 'monthly_ai_credits';

    public function label(): string
    {
        return match ($this) {
            self::Links => 'Short Links',
            self::QrCodes => 'QR Codes',
            self::BioPages => 'Bio Pages',
            self::CustomDomains => 'Custom Domains',
            self::Campaigns => 'Campaigns',
            self::Pixels => 'Tracking Pixels',
            self::SplashPages => 'Splash & Overlays',
            self::TeamMembers => 'Team Members',
            self::MonthlyAiCredits => 'Monthly AI Credits',
        };
    }
}
