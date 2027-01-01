<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('exposes Phase 5 Filament admin resources and settings to admins and forbids regular users', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $regular = User::factory()->create();
    $regular->assignRole(RoleName::User->value);

    $paths = [
        '/admin/social-auth-settings',
        '/admin/api-tokens',
        '/admin/webhook-endpoints',
        '/admin/integration-settings',
        '/admin/ai-usage-logs',
        '/admin/ai-settings',
    ];

    foreach ($paths as $path) {
        $this->actingAs($admin)->get($path)->assertOk();
        $this->actingAs($regular)->get($path)->assertForbidden();
    }
});
