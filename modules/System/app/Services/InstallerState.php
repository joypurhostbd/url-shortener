<?php

declare(strict_types=1);

namespace Modules\System\Services;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class InstallerState
{
    public function lockFilePath(): string
    {
        return (string) config('system.installer.lock_file', storage_path('app/installed.lock'));
    }

    public function hasLockFile(): bool
    {
        return is_file($this->lockFilePath());
    }

    /**
     * Defense-in-depth installation check: locked if installed.lock exists
     * OR if a super-admin user has already been provisioned in the database.
     * In production, DB connectivity errors fail CLOSED (return true) so an outage cannot reopen /install.
     */
    public function isInstalled(): bool
    {
        if ($this->hasLockFile()) {
            return true;
        }

        try {
            if (Schema::hasTable('users') && Schema::hasTable('roles') && Schema::hasTable('model_has_roles')) {
                return User::role(RoleName::SuperAdmin->value)->exists();
            }
        } catch (\Throwable) {
            // Fail closed in production so transient DB outages never expose /install
            return app()->environment('production');
        }

        return false;
    }

    public function writeLockFile(string $installedByEmail): void
    {
        $path = $this->lockFilePath();
        $dir = dirname($path);

        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException("Unable to create lock file directory: {$dir}");
        }

        $payload = json_encode([
            'installed_at' => now()->toIso8601String(),
            'version' => (string) config('system.version', '1.0.0'),
            'installed_by' => $installedByEmail,
            'php_version' => PHP_VERSION,
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

        $tmp = $path.'.tmp.'.bin2hex(random_bytes(4));
        if (file_put_contents($tmp, $payload, LOCK_EX) === false) {
            throw new RuntimeException("Failed to write temporary installer lock file at {$tmp}.");
        }

        @chmod($tmp, 0600);

        if (! rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException("Failed to finalize installer lock file at {$path}.");
        }
    }
}
