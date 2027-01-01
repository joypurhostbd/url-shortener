<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\System\Contracts\ReleaseVerifier;
use Modules\System\Data\HealthCheckData;
use Nwidart\Modules\Facades\Module;

final class SystemHealthAuditor
{
    public function __construct(
        private readonly InstallerState $installerState,
        private readonly ReleaseVerifier $verifier,
        private readonly SystemVersionResolver $versionResolver,
    ) {}

    /**
     * @return list<HealthCheckData>
     */
    public function audit(): array
    {
        $checks = [];

        /** @var list<string> $requiredExts */
        $requiredExts = (array) config('system.installer.required_extensions', ['pdo_mysql', 'mbstring', 'openssl', 'gd', 'sodium', 'zip', 'intl']);
        $missingExts = array_values(array_filter($requiredExts, static fn (string $ext): bool => ! extension_loaded($ext)));
        $phpOk = version_compare(PHP_VERSION, (string) config('system.min_php', '8.6.0'), '>=') && $missingExts === [];
        $checks[] = new HealthCheckData(
            name: 'PHP Runtime & Extensions',
            status: $phpOk ? 'ok' : 'error',
            detail: 'PHP '.PHP_VERSION.($missingExts === [] ? ' · all '.count($requiredExts).' required extensions loaded' : ' · missing: '.implode(', ', $missingExts)),
        );

        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $ms = round((microtime(true) - $start) * 1000, 1);
            $checks[] = new HealthCheckData('Database Connection', 'ok', config('database.default')." connected ({$ms}ms)");
        } catch (\Throwable $e) {
            $checks[] = new HealthCheckData('Database Connection', 'error', $e->getMessage());
        }

        try {
            $probeKey = 'system:health:probe';
            Cache::put($probeKey, 'ok', 10);
            $ok = Cache::get($probeKey) === 'ok';
            $checks[] = new HealthCheckData('Cache Store', $ok ? 'ok' : 'error', config('cache.default').($ok ? ' read/write ok' : ' probe failed'));
        } catch (\Throwable $e) {
            $checks[] = new HealthCheckData('Cache Store', 'error', $e->getMessage());
        }

        $storagePaths = [storage_path(), storage_path('logs'), storage_path('framework')];
        $unwritable = array_values(array_filter($storagePaths, static fn (string $path): bool => ! is_dir($path) || ! is_writable($path)));
        $checks[] = new HealthCheckData(
            name: 'Storage Writable',
            status: $unwritable === [] ? 'ok' : 'error',
            detail: $unwritable === [] ? 'storage/, logs/, and framework/ are writable' : 'Unwritable paths: '.implode(', ', $unwritable),
        );

        $appKey = trim((string) config('app.key', ''));
        $checks[] = new HealthCheckData(
            name: 'Application Encryption Key',
            status: $appKey !== '' ? 'ok' : 'error',
            detail: $appKey !== '' ? 'APP_KEY configured' : 'APP_KEY is missing',
        );

        $isProd = app()->environment('production');
        $debugOn = (bool) config('app.debug', false);
        $checks[] = new HealthCheckData(
            name: 'Debug Mode Posture',
            status: ($isProd && $debugOn) ? 'error' : 'ok',
            detail: 'APP_ENV='.app()->environment().', APP_DEBUG='.($debugOn ? 'true' : 'false'),
        );

        $checks[] = new HealthCheckData(
            name: 'Web Installer Lock',
            status: $this->installerState->isInstalled() ? 'ok' : 'warn',
            detail: $this->installerState->hasLockFile()
                ? 'Locked via installed.lock'
                : ($this->installerState->isInstalled() ? 'Locked via super-admin presence (run system:install-lock)' : 'Installer unlocked'),
        );

        $checks[] = new HealthCheckData(
            name: 'Ed25519 Signed Updater',
            status: $this->verifier->isConfigured() ? 'ok' : 'info',
            detail: $this->verifier->isConfigured() ? 'Configured with Ed25519 public key & channel' : 'Disabled (fail-closed until UPDATE_PUBLIC_KEY & UPDATE_CHANNEL_URL are set)',
        );

        $enabledCount = count(Module::allEnabled());
        $checks[] = new HealthCheckData(
            name: 'Modular Monolith Registry',
            status: 'ok',
            detail: "{$enabledCount} modules enabled · v".$this->versionResolver->current(),
        );

        return $checks;
    }
}
