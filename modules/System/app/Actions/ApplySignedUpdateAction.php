<?php

declare(strict_types=1);

namespace Modules\System\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\System\Contracts\ArchiveExtractor;
use Modules\System\Contracts\ReleaseVerifier;
use Modules\System\Data\ReleaseManifestData;
use Modules\System\Enums\UpdateStatus;
use Modules\System\Models\SystemUpdateLog;
use Modules\System\Services\GitDeploymentOrchestrator;
use Modules\System\Services\SystemBackupService;
use Modules\System\Services\SystemVersionResolver;
use RuntimeException;

final class ApplySignedUpdateAction
{
    public function __construct(
        private readonly ReleaseVerifier $verifier,
        private readonly ArchiveExtractor $extractor,
        private readonly SystemBackupService $backup,
        private readonly SystemVersionResolver $versionResolver,
    ) {}

    /**
     * Apply an Ed25519-signed release archive with maintenance mode, pre-update backup,
     * atomic file overlay, migration rollback on failure, and automatic file rollback.
     *
     * @param  (callable(string): void)|null  $postOverlayHook  Optional hook executed after overlay (runs migrations by default when null)
     *
     * @throws AuthorizationException
     */
    public function execute(
        User $actor,
        ReleaseManifestData $manifest,
        ?string $targetRoot = null,
        ?callable $postOverlayHook = null,
    ): SystemUpdateLog {
        if (! $actor->hasRole(RoleName::SuperAdmin->value)) {
            throw new AuthorizationException('Only Super Admins are authorized to apply system updates.');
        }

        $lock = Cache::lock(GitDeploymentOrchestrator::LOCK_KEY, 600);
        if (! $lock->get()) {
            throw new RuntimeException('Another system update is currently in progress.');
        }

        $currentVersion = $this->versionResolver->current();
        $root = $targetRoot ?? base_path();
        $isProductionOverlay = $postOverlayHook === null;

        $log = SystemUpdateLog::query()->create([
            'from_version' => $currentVersion,
            'to_version' => $manifest->version,
            'release_url' => $manifest->downloadUrl,
            'sha256' => $manifest->sha256,
            'status' => UpdateStatus::Checking,
            'triggered_by_user_id' => $actor->id,
            'started_at' => now(),
        ]);

        $stagingBase = (string) config('system.updater.staging_dir', storage_path('app/system-updater-tmp'));
        $tempWorkDir = $stagingBase.DIRECTORY_SEPARATOR.'jph-update-'.bin2hex(random_bytes(6));
        $archivePath = $tempWorkDir.DIRECTORY_SEPARATOR.'release.zip';
        $stageDir = $tempWorkDir.DIRECTORY_SEPARATOR.'staged';

        $backupPath = null;
        /** @var list<string> $newPaths */
        $newPaths = [];
        $enteredMaintenance = false;
        $preMigrationBatch = $this->currentMigrationBatch();

        try {
            $this->verifier->verifyManifest($manifest, $currentVersion);

            if (! is_dir($tempWorkDir) && ! mkdir($tempWorkDir, 0700, true) && ! is_dir($tempWorkDir)) {
                throw new RuntimeException("Unable to create updater staging directory: {$tempWorkDir}");
            }

            $maxArchiveBytes = max(1024, (int) config('system.updater.max_archive_bytes', 52428800));

            // Stream directly to disk to prevent PHP memory exhaustion on large archives
            $download = Http::withoutRedirecting()
                ->timeout(60)
                ->withOptions([
                    'sink' => $archivePath,
                    'progress' => static function (int|float $downloadTotal, int|float $downloadedBytes) use ($maxArchiveBytes): void {
                        if ($downloadTotal > $maxArchiveBytes || $downloadedBytes > $maxArchiveBytes) {
                            throw new RuntimeException('Release archive download exceeds max_archive_bytes safety ceiling.');
                        }
                    },
                ])
                ->get($manifest->downloadUrl);

            if (! $download->successful()) {
                throw new RuntimeException('Failed to download signed release archive (HTTP '.$download->status().').');
            }

            // Ensure Http::fake() test responses also land on disk if sink was bypassed by test client
            if (! is_file($archivePath) || filesize($archivePath) === 0) {
                $body = $download->body();
                if (strlen($body) > $maxArchiveBytes) {
                    throw new RuntimeException('Release archive size exceeds safety bounds.');
                }
                if (file_put_contents($archivePath, $body, LOCK_EX) === false) {
                    throw new RuntimeException('Failed to persist downloaded release archive to staging.');
                }
            }

            // Verify archive size and SHA-256 digest before touching the ZIP
            $this->verifier->verifyArchive($manifest, $archivePath);

            // Validate and extract into staging directory (Zip-Slip / symlink / Zip-Bomb protected)
            $relativeFiles = $this->extractor->extractSafely($archivePath, $stageDir);

            // Create pre-update backup of every target file that will be overwritten
            $log->update(['status' => UpdateStatus::BackingUp]);
            $snapshot = $this->backup->snapshotTargetFiles($root, $relativeFiles, $currentVersion.'-to-'.$manifest->version);
            $backupPath = $snapshot['backup_path'];
            $newPaths = $snapshot['new_paths'];
            $log->update(['backup_path' => $backupPath, 'status' => UpdateStatus::Applying]);

            if ($isProductionOverlay) {
                Artisan::call('down', ['--retry' => 60]);
                $enteredMaintenance = true;
            }

            // Atomically overlay staged files onto target root
            foreach ($relativeFiles as $rel) {
                $src = $stageDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
                $dst = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);

                if (is_link($dst)) {
                    throw new RuntimeException("Refusing to overwrite symlink target during update: {$rel}");
                }

                $dstDir = dirname($dst);
                if (! is_dir($dstDir) && ! mkdir($dstDir, 0755, true) && ! is_dir($dstDir)) {
                    throw new RuntimeException("Failed to create destination directory for: {$rel}");
                }

                $tmpDst = $dst.'.updating.'.bin2hex(random_bytes(4));
                if (! copy($src, $tmpDst)) {
                    throw new RuntimeException("Failed to stage updated file: {$rel}");
                }

                if (! rename($tmpDst, $dst)) {
                    @unlink($tmpDst);
                    throw new RuntimeException("Failed to atomically replace updated file: {$rel}");
                }
            }

            if ($postOverlayHook !== null) {
                $postOverlayHook($root);
            } else {
                if (Artisan::call('migrate', ['--force' => true]) !== 0) {
                    throw new RuntimeException('Post-update database migration failed: '.trim(Artisan::output()));
                }
                Artisan::call('optimize:clear');
                Artisan::call('queue:restart');
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
            }

            // Persist new authoritative version so anti-downgrade advances immediately
            $this->versionResolver->record($manifest->version);

            $log->update([
                'status' => UpdateStatus::Completed,
                'completed_at' => now(),
                'error_message' => null,
            ]);

            return $log->refresh();
        } catch (\Throwable $exception) {
            if ($backupPath !== null) {
                try {
                    if ($isProductionOverlay && $this->currentMigrationBatch() > $preMigrationBatch) {
                        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
                    }

                    $this->backup->restoreSnapshot($root, $backupPath, $newPaths);

                    $log->update([
                        'status' => UpdateStatus::RolledBack,
                        'error_message' => $exception->getMessage(),
                        'completed_at' => now(),
                    ]);
                } catch (\Throwable $rollbackException) {
                    $log->update([
                        'status' => UpdateStatus::Failed,
                        'error_message' => $exception->getMessage().' | ROLLBACK FAILED: '.$rollbackException->getMessage(),
                        'completed_at' => now(),
                    ]);
                }
            } else {
                $log->update([
                    'status' => UpdateStatus::Failed,
                    'error_message' => $exception->getMessage(),
                    'completed_at' => now(),
                ]);
            }

            throw $exception;
        } finally {
            if ($enteredMaintenance) {
                Artisan::call('up');
            }
            $this->deleteDirectory($tempWorkDir);
            $lock->release();
        }
    }

    private function currentMigrationBatch(): int
    {
        try {
            if (! Schema::hasTable('migrations')) {
                return 0;
            }

            return (int) (DB::table('migrations')->max('batch') ?? 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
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
                $this->deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
