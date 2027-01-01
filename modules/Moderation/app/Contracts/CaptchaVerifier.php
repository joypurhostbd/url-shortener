<?php

declare(strict_types=1);

namespace Modules\Moderation\Contracts;

use Modules\Moderation\Enums\CaptchaDriver;

interface CaptchaVerifier
{
    public function driver(): CaptchaDriver;

    public function isEnabled(): bool;

    public function siteKey(): ?string;

    public function verify(?string $token, ?string $remoteIp = null): bool;
}
