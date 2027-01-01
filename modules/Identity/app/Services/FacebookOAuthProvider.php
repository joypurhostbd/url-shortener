<?php

declare(strict_types=1);

namespace Modules\Identity\Services;

use Illuminate\Support\Facades\Http;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Identity\Contracts\SocialOAuthProvider;
use Modules\Identity\Data\SocialUserData;
use Modules\Identity\Enums\SocialProvider;
use RuntimeException;

final class FacebookOAuthProvider implements SocialOAuthProvider
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function provider(): SocialProvider
    {
        return SocialProvider::Facebook;
    }

    public function isEnabled(): bool
    {
        $enabled = (bool) $this->settings->get('identity.facebook_enabled', config('identity.facebook.enabled', false));

        return $enabled && $this->clientId() !== '' && $this->clientSecret() !== '';
    }

    public function authorizationUrl(string $redirectUri, string $state, ?string $codeChallenge = null): string
    {
        return 'https://www.facebook.com/v21.0/dialog/oauth?'.http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'scope' => 'email,public_profile',
            'response_type' => 'code',
        ]);
    }

    public function fetchUser(string $code, string $redirectUri, ?string $codeVerifier = null): SocialUserData
    {
        $tokenResponse = Http::timeout(15)->get('https://graph.facebook.com/v21.0/oauth/access_token', [
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'redirect_uri' => $redirectUri,
            'code' => $code,
        ]);

        if (! $tokenResponse->successful()) {
            throw new RuntimeException('Facebook OAuth token exchange failed.');
        }

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if ($accessToken === '') {
            throw new RuntimeException('Facebook OAuth returned an empty access token.');
        }

        $userResponse = Http::withToken($accessToken)->timeout(15)->get('https://graph.facebook.com/v21.0/me', [
            'fields' => 'id,name,email,picture.type(large)',
        ]);

        if (! $userResponse->successful()) {
            throw new RuntimeException('Unable to retrieve Facebook user profile.');
        }

        $id = (string) $userResponse->json('id', '');
        if ($id === '') {
            throw new RuntimeException('Facebook profile missing identifier.');
        }

        $email = $userResponse->json('email');
        $avatar = $userResponse->json('picture.data.url');

        return new SocialUserData(
            provider: SocialProvider::Facebook,
            providerUserId: $id,
            name: (string) ($userResponse->json('name') ?? 'Facebook User'),
            email: is_string($email) && $email !== '' ? strtolower($email) : null,
            emailVerified: is_string($email) && $email !== '',
            avatarUrl: is_string($avatar) ? $avatar : null,
        );
    }

    private function clientId(): string
    {
        return trim((string) $this->settings->get('identity.facebook_client_id', config('identity.facebook.client_id', '')));
    }

    private function clientSecret(): string
    {
        return trim((string) $this->settings->get('identity.facebook_client_secret', config('identity.facebook.client_secret', '')));
    }
}
