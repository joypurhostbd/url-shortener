<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Modules\System\Contracts\ArchiveExtractor;
use RuntimeException;
use ZipArchive;

final class SafeZipArchiveExtractor implements ArchiveExtractor
{
    /**
     * @return list<string>
     */
    public function extractSafely(string $archivePath, string $destinationDir): array
    {
        if (! is_file($archivePath)) {
            throw new RuntimeException('Release archive file not found.');
        }

        $maxEntries = max(1, (int) config('system.updater.max_entries', 5000));
        $maxUncompressed = max(1024, (int) config('system.updater.max_uncompressed_bytes', 209715200));

        /** @var list<string> $protectedPrefixes */
        $protectedPrefixes = (array) config('system.updater.protected_prefixes', [
            '.env',
            '.git/',
            'storage/',
            'bootstrap/cache/',
            'public/storage/',
        ]);

        $zip = new ZipArchive;
        if ($zip->open($archivePath) !== true) {
            throw new RuntimeException('Unable to open ZIP release archive.');
        }

        try {
            if ($zip->numFiles === 0 || $zip->numFiles > $maxEntries) {
                throw new RuntimeException("Release archive entry count ({$zip->numFiles}) violates safety limit.");
            }

            $declaredUncompressed = 0;
            $seenPaths = [];
            /** @var list<array{index: int, relative: string}> $validatedEntries */
            $validatedEntries = [];

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (! is_array($stat)) {
                    throw new RuntimeException("Unable to inspect archive entry at index {$i}.");
                }

                $rawName = (string) $stat['name'];
                $normalized = $this->validateEntryPath($rawName, $protectedPrefixes);

                $dedupKey = strtolower(rtrim($normalized, '/'));
                if (isset($seenPaths[$dedupKey])) {
                    throw new RuntimeException("Duplicate path entry blocked in release archive: {$rawName}");
                }
                $seenPaths[$dedupKey] = true;

                // Block Unix symlinks inside ZIP archives
                $opsys = 0;
                $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                    if ($opsys === ZipArchive::OPSYS_UNIX && (($attr >> 16) & 0170000) === 0120000) {
                        throw new RuntimeException("Symlink entry blocked in release archive: {$rawName}");
                    }
                }

                $declaredUncompressed += (int) $stat['size'];
                if ($declaredUncompressed > $maxUncompressed) {
                    throw new RuntimeException('Uncompressed archive size exceeds Zip-Bomb safety ceiling.');
                }

                if (! str_ends_with($normalized, '/')) {
                    $validatedEntries[] = ['index' => $i, 'relative' => $normalized];
                }
            }

            if (! is_dir($destinationDir) && ! mkdir($destinationDir, 0700, true) && ! is_dir($destinationDir)) {
                throw new RuntimeException('Failed to create staging directory for archive extraction.');
            }

            $actualTotalWritten = 0;
            $extracted = [];

            foreach ($validatedEntries as $entry) {
                $targetPath = $destinationDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $entry['relative']);
                $parentDir = dirname($targetPath);
                if (! is_dir($parentDir) && ! mkdir($parentDir, 0700, true) && ! is_dir($parentDir)) {
                    throw new RuntimeException("Failed to create staging parent directory for: {$entry['relative']}");
                }

                // Open strictly by numeric index to eliminate duplicate-name smuggling
                $stream = $zip->getStreamIndex($entry['index']);
                if (! is_resource($stream)) {
                    throw new RuntimeException("Failed to stream archive entry at index {$entry['index']}.");
                }

                $out = fopen($targetPath, 'wb');
                if (! is_resource($out)) {
                    fclose($stream);
                    throw new RuntimeException("Failed to write extracted file: {$entry['relative']}");
                }

                try {
                    while (! feof($stream)) {
                        $chunk = fread($stream, 8192);
                        if ($chunk === false) {
                            throw new RuntimeException("Failed to read archive stream for: {$entry['relative']}");
                        }
                        if ($chunk === '') {
                            continue;
                        }

                        $actualTotalWritten += strlen($chunk);
                        if ($actualTotalWritten > $maxUncompressed) {
                            throw new RuntimeException('Actual extracted bytes exceed Zip-Bomb safety ceiling.');
                        }

                        if (fwrite($out, $chunk) === false) {
                            throw new RuntimeException("Failed to write chunk for extracted file: {$entry['relative']}");
                        }
                    }
                } finally {
                    fclose($stream);
                    fclose($out);
                }

                $extracted[] = $entry['relative'];
            }

            return $extracted;
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  list<string>  $protectedPrefixes
     */
    private function validateEntryPath(string $rawName, array $protectedPrefixes): string
    {
        if ($rawName === '' || str_contains($rawName, "\0")) {
            throw new RuntimeException('Archive contains a null byte or empty entry name.');
        }

        $normalized = str_replace('\\', '/', $rawName);

        if (str_starts_with($normalized, '/') || preg_match('/^[A-Za-z]:/', $normalized) === 1) {
            throw new RuntimeException("Absolute path entry blocked in release archive: {$rawName}");
        }

        $segments = explode('/', rtrim($normalized, '/'));
        foreach ($segments as $segment) {
            if ($segment === '..' || $segment === '.') {
                throw new RuntimeException("Path traversal entry blocked in release archive: {$rawName}");
            }
        }

        $lower = strtolower($normalized);
        foreach ($protectedPrefixes as $prefix) {
            $cleanPrefix = strtolower($prefix);
            if ($lower === rtrim($cleanPrefix, '/') || str_starts_with($lower, $cleanPrefix)) {
                throw new RuntimeException("Protected path overwrite blocked in release archive: {$rawName}");
            }
        }

        return $normalized;
    }
}
