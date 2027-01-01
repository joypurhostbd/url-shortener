<?php

declare(strict_types=1);

namespace Modules\Moderation\Services\Captcha;

interface CaptchaDriverContract
{
    public function verify(string $token, string $secretKey, ?string $remoteIp, float $minScore): bool;
}
