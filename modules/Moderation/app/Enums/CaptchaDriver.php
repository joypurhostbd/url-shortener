<?php

declare(strict_types=1);

namespace Modules\Moderation\Enums;

enum CaptchaDriver: string
{
    case None = 'none';
    case RecaptchaV3 = 'recaptcha_v3';
    case Turnstile = 'turnstile';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Disabled',
            self::RecaptchaV3 => 'Google reCAPTCHA v3',
            self::Turnstile => 'Cloudflare Turnstile',
        };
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
