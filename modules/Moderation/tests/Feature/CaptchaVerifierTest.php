<?php

use Illuminate\Support\Facades\Http;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Moderation\Contracts\CaptchaVerifier;
use Modules\Moderation\Enums\CaptchaDriver;

it('passes by default when captcha driver is disabled', function (): void {
    $verifier = app(CaptchaVerifier::class);

    expect($verifier->isEnabled())->toBeFalse()
        ->and($verifier->verify(null))->toBeTrue();
});

it('verifies Google reCAPTCHA v3 tokens with minimum score threshold and fails closed on error', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set('moderation.captcha_driver', CaptchaDriver::RecaptchaV3->value);
    $settings->set('moderation.captcha_site_key', 'site-key-test');
    $settings->set('moderation.captcha_secret_key', 'secret-key-test', encrypt: true);
    $settings->set('moderation.recaptcha_min_score', 0.6);

    Http::fake([
        'https://www.google.com/recaptcha/api/siteverify' => Http::sequence()
            ->push(['success' => true, 'score' => 0.9], 200)
            ->push(['success' => true, 'score' => 0.2], 200)
            ->push([], 500),
    ]);

    $verifier = app(CaptchaVerifier::class);

    expect($verifier->isEnabled())->toBeTrue()
        ->and($verifier->verify(''))->toBeFalse()
        ->and($verifier->verify('valid-token', '203.0.113.10'))->toBeTrue()
        ->and($verifier->verify('low-score-token', '203.0.113.10'))->toBeFalse()
        ->and($verifier->verify('server-error-token', '203.0.113.10'))->toBeFalse();
});

it('verifies Cloudflare Turnstile tokens via HTTP strategy', function (): void {
    $settings = app(SettingsRepository::class);
    $settings->set('moderation.captcha_driver', CaptchaDriver::Turnstile->value);
    $settings->set('moderation.captcha_site_key', 'cf-site-key');
    $settings->set('moderation.captcha_secret_key', 'cf-secret-key', encrypt: true);

    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
            ->push(['success' => true], 200)
            ->push(['success' => false], 200),
    ]);

    $verifier = app(CaptchaVerifier::class);

    expect($verifier->driver())->toBe(CaptchaDriver::Turnstile)
        ->and($verifier->verify('good-turnstile-token'))->toBeTrue()
        ->and($verifier->verify('bad-turnstile-token'))->toBeFalse();
});
