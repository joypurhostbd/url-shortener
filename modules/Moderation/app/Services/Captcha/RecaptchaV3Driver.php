<?php

declare(strict_types=1);

namespace Modules\Moderation\Services\Captcha;

use Illuminate\Support\Facades\Http;
use Throwable;

final class RecaptchaV3Driver implements CaptchaDriverContract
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

            $success = (bool) $response->json('success', false);
            $score = (float) $response->json('score', 0.0);

            return $success && $score >= $minScore;
        } catch (Throwable) {
            return false;
        }
    }
}
