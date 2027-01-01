<?php

declare(strict_types=1);

namespace Modules\System\Services;

use RuntimeException;

final class SystemVersionResolver
{
    public function current(): string
    {
        $configured = trim((string) config('system.version', '1.0.0'));
        if ($configured === '') {
            $configured = '1.0.0';
        }

        $versionFile = (string) config('system.version_file', storage_path('app/system-version.txt'));
        if (is_file($versionFile)) {
            $recorded = trim((string) file_get_contents($versionFile));
            if ($recorded !== '' && version_compare($recorded, $configured, '>')) {
                return $recorded;
            }
        }

        return $configured;
    }

    public function record(string $version): void
    {
        $versionFile = (string) config('system.version_file', storage_path('app/system-version.txt'));
        $dir = dirname($versionFile);

        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException("Unable to create version directory: {$dir}");
        }

        $tmp = $versionFile.'.tmp.'.bin2hex(random_bytes(4));
        if (file_put_contents($tmp, trim($version)."\n", LOCK_EX) === false) {
            throw new RuntimeException('Failed to write authoritative version file.');
        }

        @chmod($tmp, 0600);

        if (! rename($tmp, $versionFile)) {
            @unlink($tmp);
            throw new RuntimeException('Failed to atomically persist installed system version.');
        }

        config()->set('system.version', trim($version));
    }
}
