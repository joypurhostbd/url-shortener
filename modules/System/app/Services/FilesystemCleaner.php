<?php

declare(strict_types=1);

namespace Modules\System\Services;

final class FilesystemCleaner
{
    /**
     * Safely delete a directory and all of its contents without following symlinks
     * or widening file permissions to world-writable modes.
     */
    public static function deleteDirectory(string $directory): void
    {
        if (! is_dir($directory) || is_link($directory)) {
            return;
        }

        $items = @scandir($directory);
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory.DIRECTORY_SEPARATOR.$item;

            if (is_dir($path) && ! is_link($path)) {
                self::deleteDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
