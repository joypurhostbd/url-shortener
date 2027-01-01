<?php

declare(strict_types=1);

namespace Modules\System\Contracts;

use Modules\System\Data\ReleaseManifestData;

interface ReleaseVerifier
{
    public function isConfigured(): bool;

    public function verifyManifest(ReleaseManifestData $manifest, string $currentVersion): void;

    public function verifyArchive(ReleaseManifestData $manifest, string $archivePath): void;

    public function verifyAllowedUrl(string $url): void;
}
