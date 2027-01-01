<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('exposes Phase 3 Filament admin resources to admins and forbids regular users', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $regular = User::factory()->create();
    $regular->assignRole(RoleName::User->value);

    foreach (['/admin/workspaces', '/admin/pixels', '/admin/splash-pages', '/admin/campaigns'] as $path) {
        $this->actingAs($admin)->get($path)->assertOk();
        $this->actingAs($regular)->get($path)->assertForbidden();
    }
});
