<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) config('admin.super_admin.email', ''));
        $password = (string) config('admin.super_admin.password', '');
        $name = trim((string) config('admin.super_admin.name', 'Super Admin'));

        if ($email === '' || $password === '') {
            throw new RuntimeException(
                'SuperAdminSeeder requires ADMIN_EMAIL and ADMIN_PASSWORD to be set in the environment.'
            );
        }

        Role::findOrCreate(RoleName::SuperAdmin->value, 'web');

        $admin = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name !== '' ? $name : 'Super Admin',
                'password' => $password,
            ],
        );

        if ($admin->email_verified_at === null) {
            $admin->forceFill(['email_verified_at' => now()])->save();
        }

        $admin->syncRoles([RoleName::SuperAdmin->value]);
    }
}
