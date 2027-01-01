<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Livewire\Livewire;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Moderation\Enums\CaptchaDriver;
use Modules\Moderation\Filament\Pages\ManageModerationSettings;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('exposes Domain, Moderation, and Link Filament admin pages to admins and forbids regular users', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $regular = User::factory()->create();
    $regular->assignRole(RoleName::User->value);

    $adminPaths = [
        '/admin/domains',
        '/admin/blacklist-rules',
        '/admin/moderation-settings',
        '/admin/links',
    ];

    foreach ($adminPaths as $path) {
        $this->actingAs($admin)->get($path)->assertOk();
        $this->actingAs($regular)->get($path)->assertForbidden();
    }
});

it('allows super-admin to update captcha settings with encrypted secret via Filament', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $this->actingAs($admin);

    Livewire::test(ManageModerationSettings::class)
        ->fillForm([
            'captcha_driver' => CaptchaDriver::Turnstile->value,
            'captcha_site_key' => 'turnstile-site-key',
            'captcha_secret_key' => 'turnstile-secret-value',
            'recaptcha_min_score' => 0.7,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(SettingsRepository::class);

    expect($settings->get('moderation.captcha_driver'))->toBe(CaptchaDriver::Turnstile->value)
        ->and($settings->get('moderation.captcha_site_key'))->toBe('turnstile-site-key')
        ->and($settings->get('moderation.captcha_secret_key'))->toBe('turnstile-secret-value');
});
