<?php

declare(strict_types=1);

namespace Modules\Billing\Enums;

enum PlanFeature: string
{
    case CustomDomains = 'custom_domains';
    case GeoTargeting = 'geo_targeting';
    case DeviceTargeting = 'device_targeting';
    case SplashPages = 'splash_pages';
    case Pixels = 'pixels';
    case TeamWorkspaces = 'team_workspaces';
    case Campaigns = 'campaigns';
    case ApiAccess = 'api_access';
    case AiCopilot = 'ai_copilot';

    public function label(): string
    {
        return match ($this) {
            self::CustomDomains => 'Custom Domains',
            self::GeoTargeting => 'Geo Targeting (Country & State)',
            self::DeviceTargeting => 'Device Targeting',
            self::SplashPages => 'Splash & CTA Overlay Pages',
            self::Pixels => 'Tracking Pixels (16 Providers)',
            self::TeamWorkspaces => 'Team Workspaces',
            self::Campaigns => 'Campaigns & Link Rotator',
            self::ApiAccess => 'REST API Access',
            self::AiCopilot => 'AI Copilot',
        };
    }
}
