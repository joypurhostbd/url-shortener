<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Http;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;
use Modules\Identity\Models\SocialAccount;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('signs in users via Google OAuth 2.0, verifies state CSRF, and respects Private Mode', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set('identity.google_enabled', true);
    $settings->set('identity.google_client_id', 'google-client-123');
    $settings->set('identity.google_client_secret', 'google-secret-456', encrypt: true);

    Http::fake([
        'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'g_token_abc'], 200),
        'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
            'sub' => 'google-sub-999',
            'name' => 'Sizar Test',
            'email' => 'social-user@joypurhost.com',
            'email_verified' => true,
            'picture' => 'https://example.org/avatar.png',
        ], 200),
    ]);

    // Login page shows Google button when enabled
    $this->get('/login')->assertOk()->assertSee('Google');

    // Redirect initiates session state
    $redirect = $this->get('/auth/social/google/redirect');
    $redirect->assertStatus(302);
    $location = (string) $redirect->headers->get('Location');
    expect($location)->toContain('accounts.google.com/o/oauth2/v2/auth');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $params);
    $state = (string) ($params['state'] ?? '');
    expect($state)->not->toBe('');

    // Invalid state is rejected
    $this->get('/auth/social/google/callback?code=abc&state=forged')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    // Private Mode blocks brand-new social account creation
    app(FeatureManager::class)->enable(Feature::PrivateMode);

    $redirect2 = $this->get('/auth/social/google/redirect');
    parse_str((string) parse_url((string) $redirect2->headers->get('Location'), PHP_URL_QUERY), $params2);
    $this->get('/auth/social/google/callback?code=validcode&state='.$params2['state'])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');
    expect(User::query()->where('email', 'social-user@joypurhost.com')->exists())->toBeFalse();

    // Disabling Private Mode allows sign-up + links social_accounts
    app(FeatureManager::class)->disable(Feature::PrivateMode);

    $redirect3 = $this->get('/auth/social/google/redirect');
    parse_str((string) parse_url((string) $redirect3->headers->get('Location'), PHP_URL_QUERY), $params3);
    $this->get('/auth/social/google/callback?code=validcode&state='.$params3['state'])
        ->assertRedirect('/dashboard');

    $createdUser = User::query()->where('email', 'social-user@joypurhost.com')->first();
    expect($createdUser)->not->toBeNull()
        ->and($createdUser?->hasRole(RoleName::User->value))->toBeTrue()
        ->and(SocialAccount::query()->where('provider', 'google')->where('provider_user_id', 'google-sub-999')->exists())->toBeTrue();
});

it('generates PKCE S256 challenge for X (Twitter) OAuth 2.0 redirect', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set('identity.x_enabled', true);
    $settings->set('identity.x_client_id', 'x-client-123');
    $settings->set('identity.x_client_secret', 'x-secret-456', encrypt: true);

    $redirect = $this->get('/auth/social/x/redirect');
    $redirect->assertStatus(302);
    $location = (string) $redirect->headers->get('Location');

    expect($location)->toContain('x.com/i/oauth2/authorize')
        ->and($location)->toContain('code_challenge_method=S256');
});
