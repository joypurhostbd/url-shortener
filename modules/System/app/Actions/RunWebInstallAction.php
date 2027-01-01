<?php

declare(strict_types=1);

namespace Modules\System\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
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
        $lock = Cache::lock('system:install:lock', 120);

        if (! $lock->get()) {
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

            $admin = User::query()->create([
                'name' => trim($adminName) !== '' ? trim($adminName) : 'Super Admin',
                'email' => $email,
                'password' => $adminPassword,
            ]);

            $admin->forceFill(['email_verified_at' => now()])->save();
            $admin->syncRoles([RoleName::SuperAdmin->value]);

            $this->state->writeLockFile($admin->email);

            return $admin;
        } finally {
            $lock->release();
        }
    }
}
