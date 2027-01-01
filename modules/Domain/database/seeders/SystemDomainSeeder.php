<?php

declare(strict_types=1);

namespace Modules\Domain\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;

class SystemDomainSeeder extends Seeder
{
    public function run(): void
    {
        $host = Domain::normalizeHost((string) config('domain.default_host', 'localhost'));
        $scheme = (string) config('domain.default_scheme', 'https');

        if ($host === '') {
            return;
        }

        $hasDefault = Domain::query()
            ->where('is_system', true)
            ->where('is_default', true)
            ->exists();

        Domain::query()->firstOrCreate(
            ['host' => $host],
            [
                'scheme' => $scheme,
                'is_system' => true,
                'is_default' => ! $hasDefault,
                'status' => DomainStatus::Active,
                'verified_at' => now(),
            ],
        );
    }
}
