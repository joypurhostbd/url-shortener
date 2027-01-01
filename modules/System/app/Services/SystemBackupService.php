<?php

declare(strict_types=1);

namespace Modules\System\Services;

use RuntimeException;
use ZipArchive;

final class SystemBackupService
{
    /**
     * Snapshot existing target files that will be overwritten by $relativePaths into a backup ZIP.
     *
     * @param  list<string>  $relativePaths
     * @return array{backup_path: string, new_paths: list<string>}
     */
    public function snapshotTargetFiles(string $targetRoot, array $relativePaths, string $label): array
    {
        $backupDir = (string) config('system.updater.backup_dir', storage_path('app/system-backups'));
        if (! is_dir($backupDir) && ! mkdir($backupDir, 0700, true) && ! is_dir($backupDir)) {
            throw new RuntimeException("Unable to create backup directory at {$backupDir}.");
        }

        $safeLabel = (string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $label);
        $backupPath = $backupDir.DIRECTORY_SEPARATOR.'backup-'.$safeLabel.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.zip';

        $zip = new ZipArchive;
        if ($zip->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Unable to create pre-update backup archive at {$backupPath}.");
        }

        $newPaths = [];
        $closed = false;

        try {
            foreach ($relativePaths as $rel) {
                $fullPath = $targetRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
                if (is_file($fullPath)) {
                    if ($zip->addFile($fullPath, $rel) !== true) {
                        throw new RuntimeException("Failed to add {$rel} to pre-update backup archive.");
                    }
                } else {
                    $newPaths[] = $rel;
                }
            }

            $manifestJson = json_encode([
                'created_at' => now()->toIso8601String(),
                'new_paths' => $newPaths,
            ], JSON_THROW_ON_ERROR);

            if ($zip->addFromString('.jph-backup-manifest.json', $manifestJson) !== true) {
                throw new RuntimeException('Failed to write backup manifest into pre-update archive.');
            }

            if ($zip->close() !== true) {
                throw new RuntimeException("Failed to finalize pre-update backup archive at {$backupPath}.");
            }
            $closed = true;
        } finally {
            if (! $closed) {
                $zip->close();
                if (is_file($backupPath)) {
                    @unlink($backupPath);
                }
            }
        }

        @chmod($backupPath, 0600);

        return [
            'backup_path' => $backupPath,
            'new_paths' => $newPaths,
        ];
    }

    /**
     * Restore pre-update files from backup ZIP and delete newly created files & empty dirs added during a failed update.
     *
     * @param  list<string>  $newPaths
     */
    public function restoreSnapshot(string $targetRoot, string $backupPath, array $newPaths): void
    {
        $realRoot = realpath($targetRoot) ?: rtrim($targetRoot, '\\/');

        foreach ($newPaths as $rel) {
            $full = $targetRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($full)) {
                if (! unlink($full)) {
                    throw new RuntimeException("Rollback failed: unable to delete newly added file {$rel}.");
                }
            }

            // Prune empty parent directories created during the failed update
            $parent = dirname($full);
            while (strlen($parent) > strlen($realRoot) && str_starts_with($parent, $realRoot)) {
                if (! is_dir($parent)) {
                    break;
                }
                $entries = scandir($parent);
                if (! is_array($entries) || count($entries) > 2) {
                    break;
                }
                if (! @rmdir($parent)) {
                    break;
                }
                $parent = dirname($parent);
            }
        }

        if (! is_file($backupPath)) {
            throw new RuntimeException("Rollback failed: pre-update backup archive missing at {$backupPath}.");
        }

        $zip = new ZipArchive;
        if ($zip->open($backupPath) !== true) {
            throw new RuntimeException("Rollback failed: unable to open backup archive at {$backupPath}.");
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if ($name === '' || $name === '.jph-backup-manifest.json' || str_ends_with($name, '/')) {
                    continue;
                }

                $dest = $targetRoot.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $name);
                $dir = dirname($dest);
                if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                    throw new RuntimeException("Rollback failed: unable to create directory {$dir}.");
                }

                $stream = $zip->getStreamIndex($i);
                if (! is_resource($stream)) {
                    throw new RuntimeException("Rollback failed: unable to stream {$name} from backup archive.");
                }

                $tmpDest = $dest.'.rollback.'.bin2hex(random_bytes(4));
                $out = fopen($tmpDest, 'wb');
                if (! is_resource($out)) {
                    fclose($stream);
                    throw new RuntimeException("Rollback failed: unable to open temp file for {$name}.");
                }

                try {
                    if (stream_copy_to_stream($stream, $out) === false) {
                        throw new RuntimeException("Rollback failed: unable to copy {$name} from backup archive.");
                    }
                } finally {
                    fclose($stream);
                    fclose($out);
                }

                if (! rename($tmpDest, $dest)) {
                    @unlink($tmpDest);
                    throw new RuntimeException("Rollback failed: unable to atomically restore {$name}.");
                }
            }
        } finally {
            $zip->close();
        }
    }
}
