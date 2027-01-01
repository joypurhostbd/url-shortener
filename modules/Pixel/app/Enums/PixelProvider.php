<?php

declare(strict_types=1);

namespace Modules\Pixel\Enums;

enum PixelProvider: string
{
    case Meta = 'meta';
    case GoogleAnalytics4 = 'google_analytics_4';
    case GoogleTagManager = 'google_tag_manager';
    case GoogleAds = 'google_ads';
    case XTwitter = 'x_twitter';
    case TikTok = 'tiktok';
    case LinkedIn = 'linkedin';
    case Pinterest = 'pinterest';
    case Snapchat = 'snapchat';
    case Reddit = 'reddit';
    case Quora = 'quora';
    case BingUet = 'bing_uet';
    case MicrosoftClarity = 'microsoft_clarity';
    case AdRoll = 'adroll';
    case Taboola = 'taboola';
    case Outbrain = 'outbrain';

    public function label(): string
    {
        return match ($this) {
            self::Meta => 'Meta / Facebook Pixel',
            self::GoogleAnalytics4 => 'Google Analytics 4',
            self::GoogleTagManager => 'Google Tag Manager',
            self::GoogleAds => 'Google Ads',
            self::XTwitter => 'X (Twitter) Pixel',
            self::TikTok => 'TikTok Pixel',
            self::LinkedIn => 'LinkedIn Insight Tag',
            self::Pinterest => 'Pinterest Tag',
            self::Snapchat => 'Snapchat Pixel',
            self::Reddit => 'Reddit Pixel',
            self::Quora => 'Quora Pixel',
            self::BingUet => 'Microsoft Bing UET',
            self::MicrosoftClarity => 'Microsoft Clarity',
            self::AdRoll => 'AdRoll Pixel',
            self::Taboola => 'Taboola Pixel',
            self::Outbrain => 'Outbrain Pixel',
        };
    }

    /**
     * Strict validation regex for each provider's Pixel ID (prevents raw script/XSS injection).
     */
    public function idPattern(): string
    {
        return match ($this) {
            self::Meta, self::LinkedIn, self::Pinterest, self::BingUet, self::Taboola => '/^\d{5,25}$/',
            self::GoogleAnalytics4 => '/^G-[A-Z0-9]{6,20}$/',
            self::GoogleTagManager => '/^GTM-[A-Z0-9]{5,15}$/',
            self::GoogleAds => '/^AW-\d{6,15}$/',
            self::XTwitter => '/^[a-z0-9]{5,20}$/',
            self::TikTok => '/^[A-Z0-9]{10,30}$/',
            self::Snapchat => '/^[a-f0-9-]{16,40}$/i',
            self::Reddit => '/^t2_[a-z0-9]{4,20}$/i',
            self::Quora => '/^[a-f0-9]{16,40}$/i',
            self::MicrosoftClarity => '/^[a-z0-9]{6,20}$/i',
            self::AdRoll => '/^[A-Z0-9]{10,32}$/',
            self::Outbrain => '/^[a-f0-9]{16,40}$/i',
        };
    }

    public function isValidPixelId(string $pixelId): bool
    {
        return preg_match($this->idPattern(), trim($pixelId)) === 1;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
