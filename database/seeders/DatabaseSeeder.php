<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Appearance\Database\Seeders\AppearanceDatabaseSeeder;
use Modules\Billing\Database\Seeders\BillingDatabaseSeeder;
use Modules\Cms\Database\Seeders\CmsDatabaseSeeder;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Domain\Database\Seeders\DomainDatabaseSeeder;
use Modules\Localization\Database\Seeders\LocalizationDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Single source of truth for ordered module seeders (used by CLI seeding and Web Installer).
     *
     * @return list<class-string<Seeder>>
     */
    public static function baseSeeders(): array
    {
        return [
            RolesSeeder::class,
            CoreDatabaseSeeder::class,
            DomainDatabaseSeeder::class,
            BillingDatabaseSeeder::class,
            LocalizationDatabaseSeeder::class,
            AppearanceDatabaseSeeder::class,
            CmsDatabaseSeeder::class,
        ];
    }

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ...self::baseSeeders(),
            SuperAdminSeeder::class,
        ]);
    }
}
