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
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            CoreDatabaseSeeder::class,
            DomainDatabaseSeeder::class,
            BillingDatabaseSeeder::class,
            LocalizationDatabaseSeeder::class,
            AppearanceDatabaseSeeder::class,
            CmsDatabaseSeeder::class,
            SuperAdminSeeder::class,
        ]);
    }
}
