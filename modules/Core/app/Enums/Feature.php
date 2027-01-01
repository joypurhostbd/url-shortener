<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

enum Feature: string
{
    case Registration = 'registration';
    case AnonymousShortening = 'anonymous_shortening';
    case AnonymousHistory = 'anonymous_history';
    case PrivateMode = 'private_mode';
    case Api = 'api';
    case MaintenanceNotice = 'maintenance_notice';
    case GeoTargeting = 'geo_targeting';
    case DeviceTargeting = 'device_targeting';
    case CustomDomains = 'custom_domains';
    case SplashPages = 'splash_pages';
    case Pixels = 'pixels';
    case SaasBilling = 'saas_billing';
    case AiCopilot = 'ai_copilot';
    case Integrations = 'integrations';
    case SocialLogins = 'social_logins';
    case Blog = 'blog';
    case HelpCenter = 'help_center';
    case Advertisements = 'advertisements';

    public function settingKey(): string
    {
        return 'features.'.$this->value;
    }

    public function defaultState(): bool
    {
        return match ($this) {
            self::Registration => true,
            self::AnonymousShortening => true,
            self::AnonymousHistory => true,
            self::PrivateMode => false,
            self::Api => true,
            self::MaintenanceNotice => false,
            self::GeoTargeting => true,
            self::DeviceTargeting => true,
            self::CustomDomains => true,
            self::SplashPages => true,
            self::Pixels => true,
            self::SaasBilling => true,
            self::AiCopilot => true,
            self::Integrations => true,
            self::SocialLogins => true,
            self::Blog => true,
            self::HelpCenter => true,
            self::Advertisements => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Registration => 'Public User Registration',
            self::AnonymousShortening => 'Anonymous Link Shortening',
            self::AnonymousHistory => 'Anonymous Last-10 History',
            self::PrivateMode => 'Private Service Mode',
            self::Api => 'Public REST API',
            self::MaintenanceNotice => 'Maintenance Notice Banner',
            self::GeoTargeting => 'Geo Targeting (Country & State)',
            self::DeviceTargeting => 'Device Targeting',
            self::CustomDomains => 'User Custom Domains',
            self::SplashPages => 'Splash & CTA Overlay Pages',
            self::Pixels => 'Tracking Pixels',
            self::SaasBilling => 'SaaS Billing & Plan Quotas',
            self::AiCopilot => 'AI Copilot (OpenAI / Gemini / Claude)',
            self::Integrations => 'Slack, Zapier & Outgoing Webhooks',
            self::SocialLogins => 'Social Logins (Google, Facebook, X)',
            self::Blog => 'Built-in Blog',
            self::HelpCenter => 'Dedicated Help Center & FAQ',
            self::Advertisements => 'Advertisement Slots',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Registration => 'Allow new visitors to register self-service accounts.',
            self::AnonymousShortening => 'Permit guests to shorten URLs without signing in.',
            self::AnonymousHistory => 'Track the last 10 shortened links for anonymous browser sessions.',
            self::PrivateMode => 'Restrict service usage to administrator-created accounts only.',
            self::Api => 'Enable authenticated developer API access via Sanctum tokens.',
            self::MaintenanceNotice => 'Display a non-blocking scheduled maintenance banner to users.',
            self::GeoTargeting => 'Redirect visitors based on country and state/region rules.',
            self::DeviceTargeting => 'Redirect visitors based on Desktop, Mobile, or Tablet device type.',
            self::CustomDomains => 'Allow users to connect and verify their own custom short domains.',
            self::SplashPages => 'Allow custom splash pages, CTA overlays, and media auto-pages.',
            self::Pixels => 'Allow attaching ad and analytics tracking pixels to links.',
            self::SaasBilling => 'Enable subscription plans, payment gateways, and plan quota enforcement.',
            self::AiCopilot => 'Allow metered AI generation of slugs, bio pages, and click insights.',
            self::Integrations => 'Allow Slack slash commands, Zapier REST hooks, and outgoing webhooks.',
            self::SocialLogins => 'Allow users to sign in via configured OAuth 2.0 social providers.',
            self::Blog => 'Publish articles and categories at /blog.',
            self::HelpCenter => 'Serve searchable FAQ and Help Center articles at /help.',
            self::Advertisements => 'Render configured advertisement slots on public pages.',
        };
    }
}
