<?php

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Splash\Actions\CreateSplashPageAction;
use Modules\Splash\Contracts\MediaPageDetector;
use Modules\Splash\Enums\OverlayType;
use Modules\Splash\Enums\SplashKind;

beforeEach(function (): void {
    $this->seed(SystemDomainSeeder::class);
});

it('detects supported media platforms for auto media splash pages', function (): void {
    $detector = app(MediaPageDetector::class);

    $yt = $detector->detect('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    expect($yt)->not->toBeNull()
        ->and($yt?->provider)->toBe('YouTube')
        ->and($yt?->embedUrl)->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ');

    expect($detector->detect('https://youtu.be/dQw4w9WgXcQ')?->provider)->toBe('YouTube')
        ->and($detector->detect('https://vimeo.com/123456789')?->provider)->toBe('Vimeo')
        ->and($detector->detect('https://www.dailymotion.com/video/x8abcde')?->provider)->toBe('Dailymotion')
        ->and($detector->detect('https://www.tiktok.com/@joypurhost/video/7123456789012345678')?->provider)->toBe('TikTok')
        ->and($detector->detect('https://open.spotify.com/track/4cOdK2wGLETKBW3PvgPWqT')?->provider)->toBe('Spotify')
        ->and($detector->detect('https://soundcloud.com/artist/track-name')?->provider)->toBe('SoundCloud')
        ->and($detector->detect('https://example.org/plain-article'))->toBeNull();
});

it('creates splash and CTA overlay pages, rejects unsafe CTA URLs, and renders redirect interstitials', function (): void {
    $user = User::factory()->create();
    $creator = app(CreateSplashPageAction::class);

    // Unsafe localhost SSRF CTA URL rejected
    expect(fn () => $creator->execute(
        user: $user,
        name: 'Bad Overlay',
        kind: SplashKind::Overlay,
        headline: 'Bad',
        overlayType: OverlayType::Message,
        ctaLabel: 'Click',
        ctaUrl: 'http://127.0.0.1/admin',
    ))->toThrow(ValidationException::class);

    $splash = $creator->execute(
        user: $user,
        name: 'JoypurHost Promo Splash',
        kind: SplashKind::Overlay,
        headline: 'Save 30% on NVMe Cloud VPS',
        message: 'Use promo code JPH30 at checkout.',
        overlayType: OverlayType::Coupon,
        ctaLabel: 'Claim Offer',
        ctaUrl: 'https://example.org/vps-deal',
        countdownSeconds: 5,
        brandColor: '#4F46E5',
    );

    $splashLink = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/destination-article',
        userId: $user->id,
        customSlug: 'promo-splash',
        splashPageId: $splash->id,
    ));

    $this->get('/'.$splashLink->slug)
        ->assertOk()
        ->assertSee('Save 30% on NVMe Cloud VPS')
        ->assertSee('Claim Offer')
        ->assertSee('https://example.org/destination-article', false);

    // Auto media splash for YouTube link
    $mediaLink = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        userId: $user->id,
        customSlug: 'yt-embed-demo',
        autoMediaSplash: true,
    ));

    $this->get('/'.$mediaLink->slug)
        ->assertOk()
        ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
        ->assertSee('YouTube');

    $this->actingAs($user)->get('/splash-pages')->assertOk()->assertSee('JoypurHost Promo Splash');
});
