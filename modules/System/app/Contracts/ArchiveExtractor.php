<?php

declare(strict_types=1);

namespace Modules\System\Contracts;

interface ArchiveExtractor
{
    /**
     * Validate every archive entry (Zip-Slip, symlinks, protected paths, Zip-Bomb limits)
     * and extract safely into $destinationDir.
     *
     * @return list<string> Relative paths of extracted files
     */
    public function extractSafely(string $archivePath, string $destinationDir): array;
}
