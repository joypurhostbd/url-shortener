<?php

declare(strict_types=1);

namespace Modules\Moderation\Services\Captcha;

use Illuminate\Support\Facades\Http;
use Throwable;

final class TurnstileDriver implements CaptchaDriverContract
{
    public function __construct(
        private readonly string $verifyUrl,
        private readonly int $timeoutSeconds,
    ) {}

    public function verify(string $token, string $secretKey, ?string $remoteIp, float $minScore): bool
    {
        try {
            $payload = [
                'secret' => $secretKey,
                'response' => $token,
            ];

            if ($remoteIp !== null && $remoteIp !== '') {
                $payload['remoteip'] = $remoteIp;
            }

            $response = Http::timeout($this->timeoutSeconds)
                ->asForm()
                ->post($this->verifyUrl, $payload);

            if (! $response->successful()) {
                return false;
            }

            return (bool) $response->json('success', false);
        } catch (Throwable) {
            return false;
        }
    }
}
