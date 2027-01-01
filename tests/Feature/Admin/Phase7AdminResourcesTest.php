<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

it('enforces exact RBAC on Phase 7 System Health (admin+super-admin) and 1-Click Updater (super-admin only)', function (): void {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleName::SuperAdmin->value);

    $admin = User::factory()->create();
    $admin->assignRole(RoleName::Admin->value);

    $regular = User::factory()->create();
    $regular->assignRole(RoleName::User->value);

    // System Health accessible by super-admin & admin, forbidden for user
    $this->actingAs($superAdmin)->get('/admin/system-health')->assertOk();
    $this->actingAs($admin)->get('/admin/system-health')->assertOk();
    $this->actingAs($regular)->get('/admin/system-health')->assertForbidden();

    // 1-Click Updater strictly restricted to super-admin ONLY
    $this->actingAs($superAdmin)->get('/admin/system-updater')->assertOk();
    $this->actingAs($admin)->get('/admin/system-updater')->assertForbidden();
    $this->actingAs($regular)->get('/admin/system-updater')->assertForbidden();
});
