<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Support\Str;

it('refuses to run SuperAdminSeeder when required env credentials are missing', function (): void {
    config()->set('admin.super_admin.email', null);
    config()->set('admin.super_admin.password', null);

    expect(fn () => $this->seed(SuperAdminSeeder::class))
        ->toThrow(RuntimeException::class, 'ADMIN_EMAIL and ADMIN_PASSWORD');
});

it('seeds the super-admin idempotently with ULID public_id and verified email', function (): void {
    $this->seed(RolesSeeder::class);

    config()->set('admin.super_admin.name', 'Platform Owner');
    config()->set('admin.super_admin.email', 'owner@joypurhost.test');
    config()->set('admin.super_admin.password', 'StrongLocalPassword#2027');

    $this->seed(SuperAdminSeeder::class);
    $this->seed(SuperAdminSeeder::class);

    $admins = User::query()->where('email', 'owner@joypurhost.test')->get();

    expect($admins)->toHaveCount(1);

    $admin = $admins->firstOrFail();

    expect($admin->name)->toBe('Platform Owner')
        ->and($admin->email_verified_at)->not->toBeNull()
        ->and(Str::isUlid($admin->public_id))->toBeTrue()
        ->and($admin->hasRole(RoleName::SuperAdmin->value))->toBeTrue();
});
