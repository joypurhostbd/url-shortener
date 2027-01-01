<?php

use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;
use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\Moderation\Enums\BlacklistRuleType;
use Modules\Moderation\Models\BlacklistRule;

it('blocks unsafe schemes, private or loopback hosts, and platform redirect loops', function (): void {
    Domain::query()->create([
        'host' => 'short.joypurhost.bd',
        'scheme' => 'https',
        'is_system' => true,
        'is_default' => true,
        'status' => DomainStatus::Active,
    ]);

    $checker = app(UrlSafetyChecker::class);

    expect($checker->check('javascript:alert(1)')->allowed)->toBeFalse()
        ->and($checker->check('file:///etc/passwd')->allowed)->toBeFalse()
        ->and($checker->check('http://127.0.0.1/admin')->allowed)->toBeFalse()
        ->and($checker->check('http://192.168.1.10/panel')->allowed)->toBeFalse()
        ->and($checker->check('http://localhost/internal')->allowed)->toBeFalse()
        ->and($checker->check('https://short.joypurhost.bd/abc')->allowed)->toBeFalse()
        ->and($checker->check('https://example.com/landing')->allowed)->toBeTrue();
});

it('enforces domain, tld, keyword, and regex blacklist rules with cache invalidation', function (): void {
    $checker = app(UrlSafetyChecker::class);

    expect($checker->check('https://sub.phish-example.com/login')->allowed)->toBeTrue();

    $domainRule = BlacklistRule::query()->create([
        'type' => BlacklistRuleType::Domain,
        'pattern' => 'phish-example.com',
        'reason' => 'Phishing domain',
        'is_active' => true,
    ]);

    BlacklistRule::query()->create([
        'type' => BlacklistRuleType::Tld,
        'pattern' => '.badtld',
        'reason' => 'Blocked TLD',
        'is_active' => true,
    ]);

    BlacklistRule::query()->create([
        'type' => BlacklistRuleType::Keyword,
        'pattern' => 'free-crypto-scam',
        'reason' => 'Scam keyword',
        'is_active' => true,
    ]);

    BlacklistRule::query()->create([
        'type' => BlacklistRuleType::Regex,
        'pattern' => '/\/malware-\d+\.exe$/i',
        'reason' => 'Malware payload',
        'is_active' => true,
    ]);

    expect($checker->check('https://sub.phish-example.com/login')->allowed)->toBeFalse()
        ->and($checker->check('https://promo.badtld/offer')->allowed)->toBeFalse()
        ->and($checker->check('https://example.com/free-crypto-scam-now')->allowed)->toBeFalse()
        ->and($checker->check('https://cdn.example.org/malware-42.exe')->allowed)->toBeFalse()
        ->and($checker->check('https://joypurhost.com/hosting')->allowed)->toBeTrue();

    // Disabling rule invalidates cache immediately
    $domainRule->update(['is_active' => false]);

    expect($checker->check('https://sub.phish-example.com/login')->allowed)->toBeTrue();
});
