<?php

use Illuminate\Support\Str;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;

it('normalizes hosts, enforces single default invariant, and invalidates cache on mutation', function (): void {
    $resolver = app(DomainResolver::class);

    $first = Domain::query()->create([
        'host' => 'HTTPS://Short.JoypurHost.BD/',
        'scheme' => 'https',
        'is_system' => true,
        'is_default' => true,
        'status' => DomainStatus::Active,
    ]);

    expect($first->host)->toBe('short.joypurhost.bd')
        ->and(Str::isUlid($first->public_id))->toBeTrue();

    // Warm cache
    $resolved = $resolver->resolveByHost('SHORT.JOYPURHOST.BD:443');
    expect($resolved)->not->toBeNull()
        ->and($resolved?->shortUrl('abc'))->toBe('https://short.joypurhost.bd/abc');

    // Creating a second default demotes the first
    $second = Domain::query()->create([
        'host' => 'go.joypurhost.bd',
        'scheme' => 'https',
        'is_system' => true,
        'is_default' => true,
        'status' => DomainStatus::Active,
    ]);

    expect($first->refresh()->is_default)->toBeFalse()
        ->and($second->refresh()->is_default)->toBeTrue()
        ->and($resolver->defaultDomain()->host)->toBe('go.joypurhost.bd')
        ->and(count($resolver->activeSystemDomains()))->toBe(2);

    // Disabling immediately invalidates cached resolution
    $first->update(['status' => DomainStatus::Disabled]);

    expect($resolver->resolveByHost('short.joypurhost.bd'))->toBeNull();
});
