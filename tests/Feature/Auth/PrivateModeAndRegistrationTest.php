<?php

use Illuminate\Validation\ValidationException;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;
use Modules\Link\Actions\CreateShortLinkAction;
use Modules\Link\Data\CreateLinkData;

it('blocks public registration when Registration feature is disabled', function (): void {
    app(FeatureManager::class)->disable(Feature::Registration);

    $this->get('/register')->assertForbidden();
    $this->post('/register', [
        'name' => 'Blocked User',
        'email' => 'blocked@example.com',
        'password' => 'StrongPass#2027',
        'password_confirmation' => 'StrongPass#2027',
    ])->assertForbidden();
});

it('enforces Private Service Mode by blocking registration and anonymous shortening', function (): void {
    Domain::query()->create([
        'host' => 'short.test',
        'scheme' => 'http',
        'is_system' => true,
        'is_default' => true,
        'status' => DomainStatus::Active,
    ]);

    app(FeatureManager::class)->enable(Feature::PrivateMode);

    $this->get('/register')->assertForbidden();

    $this->get('/')
        ->assertOk()
        ->assertSee('Private Service Mode');

    expect(fn () => app(CreateShortLinkAction::class)->execute(new CreateLinkData(
        originalUrl: 'https://joypurhost.com/private-check',
        userId: null,
    )))->toThrow(ValidationException::class);
});
