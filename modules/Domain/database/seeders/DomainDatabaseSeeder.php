<?php

declare(strict_types=1);

namespace Modules\Domain\Database\Seeders;

use Illuminate\Database\Seeder;

class DomainDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SystemDomainSeeder::class,
        ]);
    }
}
