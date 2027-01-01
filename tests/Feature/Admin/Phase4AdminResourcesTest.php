<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(BillingPlanSeeder::class);
});

it('exposes Phase 4 Filament billing admin resources and settings to admins and forbids regular users', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $regular = User::factory()->create();
    $regular->assignRole(RoleName::User->value);

    $paths = [
        '/admin/plans',
        '/admin/subscriptions',
        '/admin/invoices',
        '/admin/payment-transactions',
        '/admin/billing-settings',
    ];

    foreach ($paths as $path) {
        $this->actingAs($admin)->get($path)->assertOk();
        $this->actingAs($regular)->get($path)->assertForbidden();
    }
});
