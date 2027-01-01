<?php

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Actions\AddCustomDomainAction;
use Modules\Domain\Actions\VerifyCustomDomainAction;
use Modules\Domain\Contracts\DnsVerifier;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Database\Seeders\SystemDomainSeeder;
use Modules\Domain\Enums\DnsVerificationMethod;
use Modules\Domain\Enums\DomainStatus;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

beforeEach(function (): void {
    $this->seed(SystemDomainSeeder::class);
});

it('registers custom domains, verifies TXT and CNAME records via DnsVerifier, and isolates ownership', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $domain = app(AddCustomDomainAction::class)->execute($owner, 'go.joypurbrand.com', null, DnsVerificationMethod::Txt);

    expect($domain->status)->toBe(DomainStatus::PendingVerification)
        ->and($domain->is_system)->toBeFalse()
        ->and($domain->verification_token)->toStartWith('jph-verify-');

    // Duplicate registration fails
    expect(fn () => app(AddCustomDomainAction::class)->execute($other, 'go.joypurbrand.com'))
        ->toThrow(ValidationException::class);

    // Cross-user verification forbidden
    expect(fn () => app(VerifyCustomDomainAction::class)->execute($other, $domain->public_id))
        ->toThrow(AuthorizationException::class);

    // Failed DNS check keeps pending status with error message
    $failingDns = new class implements DnsVerifier
    {
        public function hasTxtRecord(string $host, string $expectedToken): bool
        {
            return false;
        }

        public function hasCnameTarget(string $host, string $expectedTarget): bool
        {
            return false;
        }
    };
    app()->instance(DnsVerifier::class, $failingDns);

    $afterFail = app(VerifyCustomDomainAction::class)->execute($owner, $domain->public_id);
    expect($afterFail->status)->toBe(DomainStatus::PendingVerification)
        ->and($afterFail->verification_error)->not->toBeNull();

    // Passing TXT check activates domain
    $passingTxt = new class($domain->verification_token) implements DnsVerifier
    {
        public function __construct(private readonly string $token) {}

        public function hasTxtRecord(string $host, string $expectedToken): bool
        {
            return $host === '_joypurhost-verify.go.joypurbrand.com' && $expectedToken === $this->token;
        }

        public function hasCnameTarget(string $host, string $expectedTarget): bool
        {
            return false;
        }
    };
    app()->instance(DnsVerifier::class, $passingTxt);

    $afterPass = app(VerifyCustomDomainAction::class)->execute($owner, $domain->public_id);
    expect($afterPass->status)->toBe(DomainStatus::Active)
        ->and($afterPass->verified_at)->not->toBeNull()
        ->and($afterPass->verification_error)->toBeNull();

    app(DomainResolver::class)->invalidateCache($afterPass->host, $afterPass->id);

    // Owner can shorten links on their verified custom domain
    $link = app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/custom-domain-offer',
        userId: $owner->id,
        domainId: $afterPass->id,
        customSlug: 'brand-deal',
    ));
    expect($link->domainId)->toBe($afterPass->id);

    // Another user cannot use owner's custom domain
    expect(fn () => app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://example.org/unauthorized',
        userId: $other->id,
        domainId: $afterPass->id,
        customSlug: 'hijack',
    )))->toThrow(ValidationException::class);

    // CNAME verification path
    $cnameDomain = app(AddCustomDomainAction::class)->execute($owner, 'lnk.joypurbrand.com', null, DnsVerificationMethod::Cname);
    app()->instance(DnsVerifier::class, new class implements DnsVerifier
    {
        public function hasTxtRecord(string $host, string $expectedToken): bool
        {
            return false;
        }

        public function hasCnameTarget(string $host, string $expectedTarget): bool
        {
            return $host === 'lnk.joypurbrand.com';
        }
    });

    $verifiedCname = app(VerifyCustomDomainAction::class)->execute($owner, $cnameDomain->public_id);
    expect($verifiedCname->status)->toBe(DomainStatus::Active);

    $this->actingAs($owner)->get('/domains')->assertOk()->assertSee('go.joypurbrand.com');
});

it('blocks adding custom domains when Feature::CustomDomains is disabled', function (): void {
    $user = User::factory()->create();
    app(FeatureManager::class)->disable(Feature::CustomDomains);

    expect(fn () => app(AddCustomDomainAction::class)->execute($user, 'go.blocked.example'))
        ->toThrow(ValidationException::class);
});
