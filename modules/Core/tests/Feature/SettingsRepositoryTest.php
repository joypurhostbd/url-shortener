<?php

use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Models\Setting;

it('stores and retrieves typed values with cache invalidation', function (): void {
    $repository = app(SettingsRepository::class);

    expect($repository->get('general.nonexistent', 'fallback'))->toBe('fallback');

    $repository->set('general.site_name', 'JoypurHost Shortener');
    $repository->set('limits.max_links', 500);
    $repository->set('limits.allowed_tlds', ['com', 'bd', 'net']);

    expect($repository->get('general.site_name'))->toBe('JoypurHost Shortener')
        ->and($repository->get('limits.max_links'))->toBe(500)
        ->and($repository->get('limits.allowed_tlds'))->toBe(['com', 'bd', 'net'])
        ->and(settings('general.site_name'))->toBe('JoypurHost Shortener');

    // Update invalidates cached group immediately
    $repository->set('general.site_name', 'JoypurHost Updated');

    expect($repository->get('general.site_name'))->toBe('JoypurHost Updated');

    // Forget removes key and invalidates cache
    $repository->forget('limits.max_links');

    expect($repository->get('limits.max_links'))->toBeNull();
});

it('encrypts sensitive settings at rest and decrypts transparently on read', function (): void {
    $repository = app(SettingsRepository::class);

    $secret = 'sk-live-super-secret-value';
    $repository->set('secrets.provider_key', $secret, encrypt: true);

    $rawRow = Setting::query()
        ->where('group', 'secrets')
        ->where('key', 'provider_key')
        ->firstOrFail();

    expect($rawRow->is_encrypted)->toBeTrue()
        ->and($rawRow->value)->not->toContain($secret)
        ->and($repository->get('secrets.provider_key'))->toBe($secret);
});

it('rejects setting keys without group.key dot notation', function (): void {
    $repository = app(SettingsRepository::class);

    expect(fn () => $repository->get('invalidkey'))
        ->toThrow(InvalidArgumentException::class);
});
