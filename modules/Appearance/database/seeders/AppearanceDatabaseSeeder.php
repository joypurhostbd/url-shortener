<?php

declare(strict_types=1);

namespace Modules\Appearance\Database\Seeders;

use Illuminate\Database\Seeder;

class AppearanceDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AppearanceSeeder::class,
        ]);
    }
}
