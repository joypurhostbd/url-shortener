<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use Illuminate\Support\Facades\Http;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Identity\Contracts\SocialOAuthProvider;
use Modules\Identity\Data\SocialUserData;
use Modules\Identity\Enums\SocialProvider;
use RuntimeException;

final class GoogleOAuthProvider implements SocialOAuthProvider
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function provider(): SocialProvider
    {
        return SocialProvider::Google;
    }

    public function isEnabled(): bool
    {
        $enabled = (bool) $this->settings->get('identity.google_enabled', config('identity.google.enabled', false));

        return $enabled && $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function authorizationUrl(string $redirectUri, string $state, ?string $codeChallenge = null): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);
    }

    public function fetchUser(string $code, string $redirectUri, ?string $codeVerifier = null): SocialUserData
    {
        $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'code' => $code,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Google OAuth token exchange failed.');
        }

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if ($accessToken === '') {
            throw new RuntimeException('Google OAuth returned an empty access token.');
        }

        $userResponse = Http::withToken($accessToken)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');

        if (! $userResponse->successful()) {
            throw new RuntimeException('Unable to retrieve Google user profile.');
        }

        $id = (string) $userResponse->json('sub', '');
        if ($id === '') {
            throw new RuntimeException('Google user profile missing subject identifier.');
        }

        $email = $userResponse->json('email');

        return new SocialUserData(
            provider: SocialProvider::Google,
            providerUserId: $id,
            name: (string) ($userResponse->json('name') ?? 'Google User'),
            email: is_string($email) && $email !== '' ? strtolower($email) : null,
            emailVerified: (bool) $userResponse->json('email_verified', false),
            avatarUrl: is_string($userResponse->json('picture')) ? (string) $userResponse->json('picture') : null,
        );
    }

    private function clientId(): string
    {
        return trim((string) $this->settings->get('identity.google_client_id', config('identity.google.client_id', '')));
    }

    private function clientSecret(): string
    {
        return trim((string) $this->settings->get('identity.google_client_secret', config('identity.google.client_secret', '')));
    }
}
