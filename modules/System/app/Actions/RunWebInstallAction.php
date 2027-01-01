<?php

declare(strict_types=1);

namespace Modules\System\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Modules\Appearance\Database\Seeders\AppearanceDatabaseSeeder;
use Modules\Billing\Database\Seeders\BillingDatabaseSeeder;
use Modules\Cms\Database\Seeders\CmsDatabaseSeeder;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Domain\Database\Seeders\DomainDatabaseSeeder;
use Modules\Localization\Database\Seeders\LocalizationDatabaseSeeder;
use Modules\System\Contracts\EnvironmentWriter;
use Modules\System\Services\InstallerState;
use Modules\System\Services\SystemRequirementsChecker;
use RuntimeException;

final class RunWebInstallAction
{
    public function __construct(
        private readonly InstallerState $state,
        private readonly SystemRequirementsChecker $requirements,
        private readonly EnvironmentWriter $envWriter,
    ) {}

    /**
     * @param  array<string, string>  $envUpdates
     */
    public function execute(
        string $adminName,
        string $adminEmail,
        string $adminPassword,
        array $envUpdates = [],
        ?string $envPath = null,
        bool $runMigrations = true,
    ): User {
        @set_time_limit(300);

        // Use filesystem flock() mutex so locking works pre-migration even under CACHE_STORE=database
        $mutexPath = storage_path('app/.installer.mutex');
        $mutexDir = dirname($mutexPath);
        if (! is_dir($mutexDir)) {
            @mkdir($mutexDir, 0755, true);
        }

        $lockHandle = @fopen($mutexPath, 'cb');
        if (! is_resource($lockHandle) || ! flock($lockHandle, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockHandle)) {
                fclose($lockHandle);
            }

            throw ValidationException::withMessages(['installer' => 'Installation is already in progress.']);
        }

        try {
            if ($this->state->isInstalled()) {
                throw ValidationException::withMessages(['installer' => 'Application is already installed and locked.']);
            }

            if (! $this->requirements->allPassed()) {
                throw ValidationException::withMessages(['installer' => 'System requirements check did not pass.']);
            }

            $email = strtolower(trim($adminEmail));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['admin_email' => 'A valid administrator email is required.']);
            }

            if (strlen($adminPassword) < 12) {
                throw ValidationException::withMessages(['admin_password' => 'Administrator password must be at least 12 characters.']);
            }

            try {
                DB::connection()->getPdo();
            } catch (\Throwable $e) {
                Log::error('Web installer DB connectivity failure', ['error' => $e->getMessage()]);

                throw ValidationException::withMessages(['database' => 'Unable to connect to the configured database. Verify .env DB settings.']);
            }

            if ($envUpdates !== [] && $envPath !== null) {
                $this->envWriter->write($envPath, $envUpdates);
            }

            if ($runMigrations && Artisan::call('migrate', ['--force' => true]) !== 0) {
                throw new RuntimeException('Database migration failed during installation.');
            }

            foreach ([
                RolesSeeder::class,
                CoreDatabaseSeeder::class,
                DomainDatabaseSeeder::class,
                BillingDatabaseSeeder::class,
                LocalizationDatabaseSeeder::class,
                AppearanceDatabaseSeeder::class,
                CmsDatabaseSeeder::class,
            ] as $seederClass) {
                if (Artisan::call('db:seed', ['--class' => $seederClass, '--force' => true]) !== 0) {
                    throw new RuntimeException("Seeder failed during installation: {$seederClass}");
                }
            }

            if (User::query()->where('email', $email)->exists()) {
                throw ValidationException::withMessages(['admin_email' => 'An account with this email already exists.']);
            }

            /** @var User $admin */
            $admin = DB::transaction(static function () use ($adminName, $email, $adminPassword): User {
                $created = User::query()->create([
                    'name' => trim($adminName) !== '' ? trim($adminName) : 'Super Admin',
                    'email' => $email,
                    'password' => $adminPassword,
                ]);

                $created->forceFill(['email_verified_at' => now()])->save();
                $created->syncRoles([RoleName::SuperAdmin->value]);

                return $created;
            });

            // Lock BOTH Stage 1 & Stage 2 immediately after Super Admin commits (before slower asset publishing)
            $this->state->writeLockFile($admin->email);

            if (! app()->environment('testing')) {
                $publicStorage = public_path('storage');
                if (! is_link($publicStorage) && ! is_dir($publicStorage)) {
                    try {
                        Artisan::call('storage:link', ['--no-interaction' => true]);
                    } catch (\Throwable) {
                        // Non-fatal on hosts disallowing symlink()
                    }
                }

                try {
                    Artisan::call('filament:assets');
                } catch (\Throwable) {
                    // Non-fatal fallback
                }

                try {
                    Artisan::call('optimize:clear');
                } catch (\Throwable) {
                    // Non-fatal fallback
                }

                // Clean up Stage 1 temporary bootstrap artifacts (composer.phar, .csrf_key)
                $this->purgeDirectory(storage_path('app/installer'));
            }

            return $admin;
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    private function purgeDirectory(string $dir): void
    {
        if (! is_dir($dir) || is_link($dir)) {
            return;
        }

        $items = scandir($dir);
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir.DIRECTORY_SEPARATOR.$item;
            if (is_dir($path) && ! is_link($path)) {
                $this->purgeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
