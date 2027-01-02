<?php

use App\Models\User;
use Livewire\Livewire;
use Modules\Analytics\Contracts\AnalyticsReader;
use Modules\Analytics\Contracts\AnalyticsRecorder;
use Modules\Analytics\Contracts\SubjectAuthorizer;
use Modules\Analytics\Data\TrackHitData;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Analytics\Livewire\SubjectStats;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

it('ingests human and bot hits, computes daily unique rollups, and parses user agents', function (): void {
    $recorder = app(AnalyticsRecorder::class);
    $reader = app(AnalyticsReader::class);

    $chromeUa = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';
    $botUa = 'Googlebot/2.1 (+http://www.google.com/bot.html)';

    // Same human visitor hits twice on same day -> 2 total hits, 1 unique
    $recorder->record(new TrackHitData(
        subjectType: AnalyticsSubjectType::Link,
        subjectId: 101,
        ownerUserId: 1,
        ipAddress: '203.0.113.50',
        userAgent: $chromeUa,
        referer: 'https://facebook.com/post/123',
        occurredAtIso: now()->toIso8601String(),
    ));

    $recorder->record(new TrackHitData(
        subjectType: AnalyticsSubjectType::Link,
        subjectId: 101,
        ownerUserId: 1,
        ipAddress: '203.0.113.50',
        userAgent: $chromeUa,
        referer: 'https://facebook.com/post/123',
        occurredAtIso: now()->toIso8601String(),
    ));

    // Different visitor -> +1 total, +1 unique
    $recorder->record(new TrackHitData(
        subjectType: AnalyticsSubjectType::Link,
        subjectId: 101,
        ownerUserId: 1,
        ipAddress: '198.51.100.12',
        userAgent: $chromeUa,
        referer: null,
        occurredAtIso: now()->toIso8601String(),
    ));

    // Bot hit -> separated from human hits
    $recorder->record(new TrackHitData(
        subjectType: AnalyticsSubjectType::Link,
        subjectId: 101,
        ownerUserId: 1,
        ipAddress: '66.249.66.1',
        userAgent: $botUa,
        referer: null,
        occurredAtIso: now()->toIso8601String(),
    ));

    $summary = $reader->summary(AnalyticsSubjectType::Link, 101, 7);

    expect($summary->totalHits)->toBe(3)
        ->and($summary->uniqueHits)->toBe(2)
        ->and($summary->botHits)->toBe(1)
        ->and($summary->dailySeries)->toHaveCount(7)
        ->and($summary->topDevices[0]->label)->toBe('Desktop')
        ->and($summary->topReferrers[0]->label)->toBe('facebook.com');

    $viewer = User::factory()->create();
    app(SubjectAuthorizer::class)->register(
        AnalyticsSubjectType::Link,
        static fn (User $u, int $id): bool => $u->id === $viewer->id && $id === 101,
    );

    $this->actingAs($viewer);

    Livewire::test(SubjectStats::class, [
        'subjectType' => AnalyticsSubjectType::Link->value,
        'subjectId' => 101,
        'title' => 'Link Stats',
    ])
        ->assertSee('Link Stats')
        ->assertSee('facebook.com')
        ->call('setDays', 7)
        ->assertSet('days', 7);
});

it('records analytics on real link redirects and enforces owner-only access to analytics and CSV export', function (): void {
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

    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/analytics-target',
        userId: $owner->id,
        customSlug: 'tracked-link',
    ));

    $this->withHeaders([
        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/126.0.0.0 Safari/537.36',
        'Referer' => 'https://x.com/joypurhost',
    ])->get('/tracked-link')->assertRedirect('https://joypurhost.com/analytics-target');

    $summary = app(AnalyticsReader::class)->summary(AnalyticsSubjectType::Link, $link->id, 7);
    expect($summary->totalHits)->toBe(1)
        ->and($summary->topReferrers[0]->label)->toBe('x.com');

    $this->actingAs($owner)
        ->get(route('links.analytics', ['publicId' => $link->publicId]))
        ->assertOk()
        ->assertSee('x.com');

    $this->actingAs($owner)
        ->get(route('links.analytics.export', ['publicId' => $link->publicId]))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $this->actingAs($intruder)
        ->get(route('links.analytics', ['publicId' => $link->publicId]))
        ->assertForbidden();

    $this->actingAs($intruder)
        ->get(route('links.analytics.export', ['publicId' => $link->publicId]))
        ->assertForbidden();
});
