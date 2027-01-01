<?php

use App\Models\User;
use Illuminate\Support\Facades\Event;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Actions\UpdateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Data\UpdateLinkData;
use Modules\Link\Enums\LinkStatus;
use Modules\Link\Enums\RedirectType;
use Modules\Link\Events\LinkClicked;
use Modules\Link\Models\Link;

beforeEach(function (): void {
    $host = (string) parse_url((string) config('app.url'), PHP_URL_HOST);

    Domain::query()->firstOrCreate(
        ['host' => $host !== '' ? strtolower($host) : 'localhost'],
        [
            'scheme' => 'http',
            'is_system' => true,
            'is_default' => true,
            'status' => DomainStatus::Active,
        ],
    );
});

it('redirects active links with 301/302, increments click count, and updates immediately on cache invalidation', function (): void {
    $user = User::factory()->create();
    $creator = app(CreateShortLinkAction::class);

    $link = $creator->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/domains',
        userId: $user->id,
        customSlug: 'jp-domains',
        redirectType: RedirectType::Permanent,
    ));

    $this->get('/jp-domains')
        ->assertRedirect('https://joypurhost.com/domains')
        ->assertStatus(301);

    expect(Link::query()->whereKey($link->id)->value('clicks_count'))->toBe(1);

    // Update destination and verify cache invalidation takes effect immediately
    app(UpdateShortLinkAction::class)->execute(
        $user,
        $link->publicId,
        new UpdateLinkData(
            originalUrl: 'https://joypurhost.com/new-target',
            status: LinkStatus::Active,
            redirectType: RedirectType::Temporary,
        ),
    );

    $this->get('/jp-domains')
        ->assertRedirect('https://joypurhost.com/new-target')
        ->assertStatus(302);
});

it('enforces expiry, disabled state, and max clicks limits', function (): void {
    $user = User::factory()->create();
    $creator = app(CreateShortLinkAction::class);

    $expired = $creator->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/old',
        userId: $user->id,
        customSlug: 'expired-link',
        expiresAt: now()->subMinute(),
    ));

    $this->get('/'.$expired->slug)->assertStatus(410);

    $capped = $creator->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/limited',
        userId: $user->id,
        customSlug: 'capped-link',
        maxClicks: 1,
    ));

    $this->get('/'.$capped->slug)->assertRedirect('https://joypurhost.com/limited');
    $this->get('/'.$capped->slug)->assertStatus(410);

    $disabled = $creator->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/off',
        userId: $user->id,
        customSlug: 'disabled-link',
    ));

    Link::query()->whereKey($disabled->id)->update(['status' => LinkStatus::Disabled->value]);
    Link::query()->findOrFail($disabled->id)->touch();

    $this->get('/'.$disabled->slug)->assertStatus(410);
});

it('protects password-locked links until unlocked in session', function (): void {
    Event::fake([LinkClicked::class]);

    $user = User::factory()->create();
    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/secret-offer',
        userId: $user->id,
        customSlug: 'vip-link',
        password: 'SuperSecretPassword!',
    ));

    $this->get('/vip-link')
        ->assertRedirect(route('link.unlock.show', ['publicId' => $link->publicId]));

    $this->get(route('link.unlock.show', ['publicId' => $link->publicId]))
        ->assertOk()
        ->assertSee('Password Protected Link');

    // Wrong password rejected
    $this->post(route('link.unlock.store', ['publicId' => $link->publicId]), [
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('password');

    // Correct password unlocks session and redirects
    $this->post(route('link.unlock.store', ['publicId' => $link->publicId]), [
        'password' => 'SuperSecretPassword!',
    ])->assertRedirect('/vip-link');

    $this->get('/vip-link')
        ->assertRedirect('https://joypurhost.com/secret-offer');

    Event::assertDispatched(LinkClicked::class);
});

it('does not collide with host application routes', function (): void {
    $this->get('/')->assertOk();
    $this->get('/login')->assertOk();
    $this->get('/register')->assertOk();
    $this->get('/up')->assertOk();
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/nonexistent-slug-xyz')->assertNotFound();
});
