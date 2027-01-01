<?php

declare(strict_types=1);

namespace Modules\Localization\Database\Seeders;

use Illuminate\Database\Seeder;

class LocalizationDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            LocalizationSeeder::class,
        ]);
    }
}
