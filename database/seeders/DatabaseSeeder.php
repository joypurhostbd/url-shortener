<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Billing\Database\Seeders\BillingDatabaseSeeder;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Domain\Database\Seeders\DomainDatabaseSeeder;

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
            SuperAdminSeeder::class,
        ]);
    }
}
