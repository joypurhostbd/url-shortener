<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Livewire\Livewire;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;
use Modules\Core\Filament\Pages\ManageSettings;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('redirects guests from admin panel to admin login', function (): void {
    $this->get('/admin')
        ->assertRedirect('/admin/login');
});

it('forbids regular users from accessing the admin panel', function (): void {
    $user = User::factory()->create();
    $user->assignRole(RoleName::User->value);

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($user)
        ->get('/admin/settings')
        ->assertForbidden();
});

it('allows super-admin and admin users to access the admin panel and core pages', function (RoleName $role): void {
    $admin = User::factory()->create();
    $admin->assignRole($role->value);

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();

    $this->actingAs($admin)
        ->get('/admin/settings')
        ->assertOk();

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertOk();
})->with([
    'super-admin' => RoleName::SuperAdmin,
    'admin' => RoleName::Admin,
]);

it('allows super-admin to update platform settings and feature flags via Filament', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $this->actingAs($admin);

    Livewire::test(ManageSettings::class)
        ->fillForm([
            'general' => [
                'site_name' => 'JoypurHost Links',
                'support_email' => 'support@joypurhost.com',
            ],
            'features' => [
                Feature::Registration->value => false,
                Feature::PrivateMode->value => true,
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(SettingsRepository::class);
    $features = app(FeatureManager::class);

    expect($settings->get('general.site_name'))->toBe('JoypurHost Links')
        ->and($settings->get('general.support_email'))->toBe('support@joypurhost.com')
        ->and($features->enabled(Feature::Registration))->toBeFalse()
        ->and($features->enabled(Feature::PrivateMode))->toBeTrue();
});
