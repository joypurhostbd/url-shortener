<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Illuminate\Support\Facades\DB;
use Modules\System\Data\RequirementCheckData;

final class SystemRequirementsChecker
{
    /**
     * @return list<RequirementCheckData>
     */
    public function checkAll(): array
    {
        $minPhp = (string) config('system.min_php', '8.6.0');
        $checks = [
            new RequirementCheckData(
                name: 'PHP Version',
                passed: version_compare(PHP_VERSION, $minPhp, '>='),
                current: PHP_VERSION,
                required: ">= {$minPhp}",
            ),
        ];

        /** @var list<string> $extensions */
        $extensions = (array) config('system.installer.required_extensions', []);
        foreach ($extensions as $ext) {
            $loaded = extension_loaded($ext);
            $checks[] = new RequirementCheckData(
                name: "PHP Extension: {$ext}",
                passed: $loaded,
                current: $loaded ? 'Loaded' : 'Missing',
                required: 'Loaded',
            );
        }

        foreach ([
            'storage/' => storage_path(),
            'bootstrap/cache/' => base_path('bootstrap/cache'),
        ] as $label => $path) {
            $writable = is_dir($path) && is_writable($path);
            $checks[] = new RequirementCheckData(
                name: "Writable: {$label}",
                passed: $writable,
                current: $writable ? 'Writable' : 'Not writable',
                required: 'Writable',
            );
        }

        return $checks;
    }

    public function allPassed(): bool
    {
        foreach ($this->checkAll() as $check) {
            if (! $check->passed) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{connected: bool, detail: string}
     */
    public function checkDatabaseConnection(): array
    {
        try {
            DB::connection()->getPdo();

            return [
                'connected' => true,
                'detail' => (string) config('database.default').' connected',
            ];
        } catch (\Throwable) {
            return [
                'connected' => false,
                'detail' => 'Unable to connect to the configured database. Check .env DB settings.',
            ];
        }
    }
}
