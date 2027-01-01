<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Modules\Appearance\Database\Seeders\AppearanceSeeder;
use Modules\Cms\Database\Seeders\CmsDefaultSeeder;
use Modules\Localization\Database\Seeders\LocalizationSeeder;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(LocalizationSeeder::class);
    $this->seed(AppearanceSeeder::class);
    $this->seed(CmsDefaultSeeder::class);
});

it('exposes Phase 6 Filament CMS, Localization, and Appearance admin resources to admins and forbids regular users', function (): void {
    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $regular = User::factory()->create();
    $regular->assignRole(RoleName::User->value);

    $paths = [
        '/admin/blog-categories',
        '/admin/blog-posts',
        '/admin/custom-pages',
        '/admin/help-categories',
        '/admin/help-articles',
        '/admin/languages',
        '/admin/translations',
        '/admin/themes',
        '/admin/ad-slots',
    ];

    foreach ($paths as $path) {
        $this->actingAs($admin)->get($path)->assertOk();
        $this->actingAs($regular)->get($path)->assertForbidden();
    }
});
