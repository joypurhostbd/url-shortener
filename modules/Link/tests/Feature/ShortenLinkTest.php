<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Actions\DeleteShortLinkAction;
use Modules\Link\Actions\UpdateShortLinkAction;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\UpdateLinkData;
use Modules\Link\Events\LinkCreated;
use Modules\Link\Livewire\LinkManager;
use Modules\Moderation\Enums\CaptchaDriver;

beforeEach(function (): void {
    Domain::query()->create([
        'host' => 'short.test',
        'scheme' => 'http',
        'is_system' => true,
        'is_default' => true,
        'status' => DomainStatus::Active,
    ]);
});

it('creates short links with generated and custom slugs and rejects reserved or duplicate slugs', function (): void {
    Event::fake([LinkCreated::class]);

    $user = User::factory()->create();
    $action = app(CreateShortLinkAction::class);

    $generated = $action->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/vps',
        userId: $user->id,
    ));

    expect($generated->slug)->not->toBeEmpty()
        ->and($generated->originalUrl)->toBe('https://joypurhost.com/vps');

    Event::assertDispatched(LinkCreated::class);

    $custom = $action->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/hosting',
        userId: $user->id,
        customSlug: 'promo-2027',
    ));

    expect($custom->slug)->toBe('promo-2027');

    // Reserved slug rejected
    expect(fn () => $action->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/x',
        userId: $user->id,
        customSlug: 'admin',
    )))->toThrow(ValidationException::class);

    // Duplicate slug on same domain rejected
    expect(fn () => $action->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/y',
        userId: $user->id,
        customSlug: 'promo-2027',
    )))->toThrow(ValidationException::class);
});

it('enforces strict cross-user ownership isolation on update and delete', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/owner-link',
        userId: $owner->id,
        customSlug: 'owner-only',
    ));

    expect(fn () => app(UpdateShortLinkAction::class)->execute(
        $intruder,
        $link->publicId,
        new UpdateLinkData(originalUrl: 'https://evil.example.com'),
    ))->toThrow(AuthorizationException::class);

    expect(fn () => app(DeleteShortLinkAction::class)->execute($intruder, $link->publicId))
        ->toThrow(AuthorizationException::class);

    // Owner can update and delete
    $updated = app(UpdateShortLinkAction::class)->execute(
        $owner,
        $link->publicId,
        new UpdateLinkData(originalUrl: 'https://joypurhost.com/updated', title: 'Updated Title'),
    );

    expect($updated->originalUrl)->toBe('https://joypurhost.com/updated')
        ->and($updated->title)->toBe('Updated Title');

    app(DeleteShortLinkAction::class)->execute($owner, $link->publicId);

    expect(app(LinkRepository::class)->findByPublicId($link->publicId))->toBeNull();
});

it('tracks anonymous user history capped at the last 10 links and requires captcha for guests only when enabled', function (): void {
    $action = app(CreateShortLinkAction::class);
    $tokenHash = hash('sha256', str_repeat('a', 64));

    for ($i = 1; $i <= 12; $i++) {
        $action->execute(new CreateLinkData(
            originalUrl: "https://example.com/item-{$i}",
            userId: null,
            anonymousTokenHash: $tokenHash,
        ));
    }

    $recent = app(LinkRepository::class)->recentForAnonymousToken($tokenHash, 10);

    expect($recent)->toHaveCount(10)
        ->and($recent[0]->originalUrl)->toBe('https://example.com/item-12')
        ->and($recent[9]->originalUrl)->toBe('https://example.com/item-3');

    // Enable Turnstile captcha: guests blocked without valid token, authenticated users unaffected
    $settings = app(SettingsRepository::class);
    $settings->set('moderation.captcha_driver', CaptchaDriver::Turnstile->value);
    $settings->set('moderation.captcha_secret_key', 'cf-secret', encrypt: true);

    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false], 200),
    ]);

    expect(fn () => $action->execute(new CreateLinkData(
        originalUrl: 'https://example.com/guest-needs-captcha',
        userId: null,
        captchaToken: 'invalid',
    )))->toThrow(ValidationException::class);

    $user = User::factory()->create();
    $authLink = $action->execute(new CreateLinkData(
        originalUrl: 'https://example.com/auth-bypasses-captcha',
        userId: $user->id,
    ));

    expect($authLink->originalUrl)->toBe('https://example.com/auth-bypasses-captcha');
});

it('allows authenticated users to create and manage links via LinkManager Livewire component', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test(LinkManager::class)
        ->set('original_url', 'https://joypurhost.com/cloud')
        ->set('custom_slug', 'cloud-vps')
        ->set('title', 'Cloud VPS')
        ->call('createLink')
        ->assertHasNoErrors()
        ->assertSee('cloud-vps')
        ->assertSee('Cloud VPS');
});
