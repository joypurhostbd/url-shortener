<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use Illuminate\Support\Facades\Http;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Identity\Contracts\SocialOAuthProvider;
use Modules\Identity\Data\SocialUserData;
use Modules\Identity\Enums\SocialProvider;
use RuntimeException;

final class XTwitterOAuthProvider implements SocialOAuthProvider
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function provider(): SocialProvider
    {
        return SocialProvider::X;
    }

    public function isEnabled(): bool
    {
        $enabled = (bool) $this->settings->get('identity.x_enabled', config('identity.x.enabled', false));

        return $enabled && $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function authorizationUrl(string $redirectUri, string $state, ?string $codeChallenge = null): string
    {
        return 'https://x.com/i/oauth2/authorize?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId(),
            'redirect_uri' => $redirectUri,
            'scope' => 'users.read tweet.read',
            'state' => $state,
            'code_challenge' => (string) $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);
    }

    public function fetchUser(string $code, string $redirectUri, ?string $codeVerifier = null): SocialUserData
    {
        $tokenResponse = Http::withBasicAuth($this->clientId(), $this->clientSecret())
            ->asForm()
            ->timeout(15)
            ->post('https://api.x.com/2/oauth2/token', [
                'code' => $code,
                'grant_type' => 'authorization_code',
                'client_id' => $this->clientId(),
                'redirect_uri' => $redirectUri,
                'code_verifier' => (string) $codeVerifier,
            ]);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('X OAuth token exchange failed.');
        }

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if ($accessToken === '') {
            throw new RuntimeException('X OAuth returned an empty access token.');
        }

        $userResponse = Http::withToken($accessToken)->timeout(15)->get('https://api.x.com/2/users/me', [
            'user.fields' => 'profile_image_url',
        ]);

        if (! $userResponse->successful()) {
            throw new RuntimeException('Unable to retrieve X user profile.');
        }

        $id = (string) $userResponse->json('data.id', '');
        if ($id === '') {
            throw new RuntimeException('X user profile missing identifier.');
        }

        $username = (string) $userResponse->json('data.username', 'xuser');
        $name = (string) ($userResponse->json('data.name') ?? $username);
        $avatar = $userResponse->json('data.profile_image_url');

        return new SocialUserData(
            provider: SocialProvider::X,
            providerUserId: $id,
            name: $name,
            email: null,
            emailVerified: false,
            avatarUrl: is_string($avatar) ? $avatar : null,
        );
    }

    private function clientId(): string
    {
        return trim((string) $this->settings->get('identity.x_client_id', config('identity.x.client_id', '')));
    }

    private function clientSecret(): string
    {
        return trim((string) $this->settings->get('identity.x_client_secret', config('identity.x.client_secret', '')));
    }
}
