<?php

declare(strict_types=1);

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\AiCopilot\Actions\GenerateClickInsightsAction;
use Modules\Analytics\Enums\AnalyticsSubjectType;
use Modules\Analytics\Livewire\SubjectStats;
use Modules\Appearance\Services\SafeHtmlSanitizer;
use Modules\Campaign\Actions\AttachLinkToCampaignAction;
use Modules\Campaign\Models\Campaign;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Database\Seeders\DomainDatabaseSeeder;
use Modules\Integration\Livewire\IntegrationManager;
use Modules\Integration\Models\SlackInstallation;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;
use Modules\Link\Models\Link;
use Modules\Moderation\Services\DefaultUrlSafetyChecker;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    foreach (RoleName::cases() as $role) {
        Role::findOrCreate($role->value, 'web');
    }

    $this->seed(DomainDatabaseSeeder::class);
});

it('registers SendEmailVerificationNotification at most once for Registered events', function (): void {
    $listeners = Event::getListeners(Registered::class);
    $verificationCount = 0;

    foreach ($listeners as $listener) {
        if (is_string($listener) && str_contains($listener, SendEmailVerificationNotification::class)) {
            $verificationCount++;
        } elseif ($listener instanceof Closure) {
            $ref = new ReflectionFunction($listener);
            $vars = $ref->getStaticVariables();
            if (($vars['listener'] ?? null) === SendEmailVerificationNotification::class) {
                $verificationCount++;
            }
        }
    }

    expect($verificationCount)->toBeLessThanOrEqual(1);
});

it('blocks DNS-resolved private IPv4 and IPv6 addresses in DefaultUrlSafetyChecker', function (): void {
    $checkerV4 = new DefaultUrlSafetyChecker(
        cache: app(CacheFactory::class)->store(),
        domains: app(DomainResolver::class),
        cacheKey: 'test:moderation:v4',
        cacheTtlSeconds: 60,
        allowPrivateHosts: false,
        dnsResolver: static fn (string $host): array => ['169.254.169.254'],
    );

    expect($checkerV4->check('https://metadata.attacker.test/latest')->allowed)->toBeFalse();

    $checkerV6 = new DefaultUrlSafetyChecker(
        cache: app(CacheFactory::class)->store(),
        domains: app(DomainResolver::class),
        cacheKey: 'test:moderation:v6',
        cacheTtlSeconds: 60,
        allowPrivateHosts: false,
        dnsResolver: static fn (string $host): array => ['::1'],
    );

    expect($checkerV6->check('https://loopback6.attacker.test/')->allowed)->toBeFalse();
});

it('sanitizes regex-bypass XSS payloads with DOM allowlist in SafeHtmlSanitizer', function (): void {
    $sanitizer = new SafeHtmlSanitizer;

    $payloads = [
        '<img/onerror=alert(1) src=x>',
        '<a href=javascript:alert(1)>click</a>',
        '<a href="&#106;avascript:alert(1)">entity</a>',
        '<svg onload=alert(1)><script>alert(2)</script></svg>',
    ];

    foreach ($payloads as $payload) {
        $result = $sanitizer->sanitize($payload);
        expect(strtolower($result))->not->toContain('onerror');
        expect(strtolower($result))->not->toContain('onload');
        expect(strtolower($result))->not->toContain('javascript:');
        expect(strtolower($result))->not->toContain('<script');
        expect(strtolower($result))->not->toContain('<svg');
    }

    $safe = $sanitizer->sanitize('<a href="https://joypurhost.com" target="_blank">Host</a>');
    expect($safe)->toContain('https://joypurhost.com');
    expect($safe)->toContain('noopener noreferrer');
});

it('blocks cross-tenant IDOR in Analytics SubjectStats Livewire component', function (): void {
    $owner = User::factory()->create();
    $attacker = User::factory()->create();

    $linkData = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/owner-secret',
        userId: $owner->id,
    ));

    $this->actingAs($attacker);

    Livewire::test(SubjectStats::class, [
        'subjectType' => AnalyticsSubjectType::Link->value,
        'subjectId' => $linkData->id,
    ])->assertForbidden();

    $this->actingAs($owner);

    Livewire::test(SubjectStats::class, [
        'subjectType' => AnalyticsSubjectType::Link->value,
        'subjectId' => $linkData->id,
    ])->assertOk();
});

it('prevents Slack workspace takeover by another user in IntegrationManager', function (): void {
    $victim = User::factory()->create();
    $attacker = User::factory()->create();

    app(SettingsRepository::class)->set(Feature::Integrations->settingKey(), true);

    SlackInstallation::query()->create([
        'user_id' => $victim->id,
        'slack_team_id' => 'TVICTIM123',
        'team_name' => 'Victim Corp',
        'is_active' => true,
    ]);

    $this->actingAs($attacker);

    Livewire::test(IntegrationManager::class)
        ->set('slack_team_id', 'TVICTIM123')
        ->set('slack_team_name', 'Attacker Hijack')
        ->call('connectSlack')
        ->assertHasErrors(['slack_team_id']);

    expect(SlackInstallation::query()->where('slack_team_id', 'TVICTIM123')->value('user_id'))
        ->toBe($victim->id);
});

it('blocks attaching another users link to a campaign', function (): void {
    $victim = User::factory()->create();
    $attacker = User::factory()->create();

    $victimLink = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/private-doc',
        userId: $victim->id,
    ));

    $campaign = Campaign::query()->create([
        'user_id' => $attacker->id,
        'name' => 'Attacker Campaign',
        'slug' => 'attacker-campaign-1',
        'is_active' => true,
    ]);

    expect(fn () => app(AttachLinkToCampaignAction::class)->execute($attacker, $campaign, $victimLink->id))
        ->toThrow(AuthorizationException::class);
});

it('blocks AI click insights IDOR when workspaceId is null on another users link', function (): void {
    $victim = User::factory()->create();
    $attacker = User::factory()->create();

    $victimLink = Link::query()->create([
        'domain_id' => app(DomainResolver::class)->defaultDomain()?->id,
        'user_id' => $victim->id,
        'workspace_id' => null,
        'slug' => 'victim-null-ws',
        'original_url' => 'https://example.org/victim',
        'status' => 'active',
        'redirect_type' => 302,
    ]);

    expect(fn () => app(GenerateClickInsightsAction::class)->execute($attacker, $victimLink->public_id, 30, null, null))
        ->toThrow(ValidationException::class);
});

it('enforces Sanctum token abilities on Developer API v1 routes', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $readOnlyToken = $admin->createToken('readonly', ['links:read'])->plainTextToken;

    $this->withToken($readOnlyToken)->getJson('/api/v1/links')->assertOk();

    $this->withToken($readOnlyToken)
        ->postJson('/api/v1/links', ['original_url' => 'https://example.org/blocked'])
        ->assertForbidden();
});
