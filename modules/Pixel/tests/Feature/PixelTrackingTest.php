<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Pixel\Actions\CreatePixelAction;
use Modules\Pixel\Actions\DeletePixelAction;
use Modules\Pixel\Contracts\PixelResolver;
use Modules\Pixel\Enums\PixelProvider;

beforeEach(function (): void {
    $this->seed(SystemDomainSeeder::class);
});

it('validates all 16 pixel providers and rejects XSS or malformed IDs', function (): void {
    $validSamples = [
        PixelProvider::Meta->value => '123456789012345',
        PixelProvider::GoogleAnalytics4->value => 'G-ABCDEF1234',
        PixelProvider::GoogleTagManager->value => 'GTM-ABC1234',
        PixelProvider::GoogleAds->value => 'AW-123456789',
        PixelProvider::XTwitter->value => 'o12345',
        PixelProvider::TikTok->value => 'C1234567890ABC',
        PixelProvider::LinkedIn->value => '1234567',
        PixelProvider::Pinterest->value => '2612345678901',
        PixelProvider::Snapchat->value => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
        PixelProvider::Reddit->value => 't2_abcd1234',
        PixelProvider::Quora->value => 'abcdef1234567890abcdef1234567890',
        PixelProvider::BingUet->value => '12345678',
        PixelProvider::MicrosoftClarity->value => 'abc123def4',
        PixelProvider::AdRoll->value => 'ABCDEFGHIJ12345',
        PixelProvider::Taboola->value => '1234567',
        PixelProvider::Outbrain->value => 'abcdef1234567890abcdef1234567890',
    ];

    expect(count(PixelProvider::cases()))->toBe(16);

    $user = User::factory()->create();
    $creator = app(CreatePixelAction::class);

    foreach (PixelProvider::cases() as $provider) {
        $validId = $validSamples[$provider->value];
        expect($provider->isValidPixelId($validId))->toBeTrue();
        expect($provider->isValidPixelId('<script>alert(1)</script>'))->toBeFalse();
        expect($provider->isValidPixelId($validId.'";alert(1);//'))->toBeFalse();

        $pixel = $creator->execute($user, $provider->label(), $provider, $validId);
        $snippet = app(PixelResolver::class)->renderHeadSnippets([$pixel->toData()]);
        expect($snippet)->toContain($validId);
    }

    expect(fn () => $creator->execute($user, 'Bad Pixel', PixelProvider::Meta, 'alert(1)'))
        ->toThrow(ValidationException::class);
});

it('renders pixel interstitial on redirect and enforces pixel ownership isolation', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $pixel = app(CreatePixelAction::class)->execute($owner, 'Launch GA4', PixelProvider::GoogleAnalytics4, 'G-LAUNCH2027');

    // Cross-user delete blocked
    expect(fn () => app(DeletePixelAction::class)->execute($other, $pixel->public_id))
        ->toThrow(AuthorizationException::class);

    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/tracked-landing',
        userId: $owner->id,
        customSlug: 'pixel-link',
        pixelIds: [$pixel->id],
    ));

    $response = $this->get('/'.$link->slug);
    $response->assertOk()
        ->assertSee('G-LAUNCH2027', false)
        ->assertSee('https://example.org/tracked-landing', false);

    $this->actingAs($owner)->get('/pixels')->assertOk()->assertSee('Launch GA4');
});
