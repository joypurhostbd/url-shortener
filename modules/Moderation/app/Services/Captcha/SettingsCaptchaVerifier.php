<?php

declare(strict_types=1);

namespace Modules\Moderation\Services\Captcha;

use Modules\Core\Contracts\SettingsRepository;
use Modules\Moderation\Contracts\CaptchaVerifier;
use Modules\Moderation\Enums\CaptchaDriver;

final class SettingsCaptchaVerifier implements CaptchaVerifier
{
    /**
     * @param  array<string, CaptchaDriverContract>  $drivers
     */
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly array $drivers,
        private readonly float $defaultMinScore,
    ) {}

    public function driver(): CaptchaDriver
    {
        $raw = (string) $this->settings->get('moderation.captcha_driver', CaptchaDriver::None->value);

        return CaptchaDriver::tryFrom($raw) ?? CaptchaDriver::None;
    }

    public function isEnabled(): bool
    {
        return $this->driver() !== CaptchaDriver::None;
    }

    public function siteKey(): ?string
    {
        $key = trim((string) $this->settings->get('moderation.captcha_site_key', ''));

        return $key !== '' ? $key : null;
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        $driver = $this->driver();

        if ($driver === CaptchaDriver::None) {
            return true;
        }

        $trimmedToken = trim((string) $token);
        $secretKey = trim((string) $this->settings->get('moderation.captcha_secret_key', ''));

        if ($trimmedToken === '' || $secretKey === '') {
            return false;
        }

        $strategy = $this->drivers[$driver->value] ?? null;

        if (! $strategy instanceof CaptchaDriverContract) {
            return false;
        }

        $minScore = (float) $this->settings->get('moderation.recaptcha_min_score', $this->defaultMinScore);

        return $strategy->verify($trimmedToken, $secretKey, $remoteIp, $minScore);
    }
}
