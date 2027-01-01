<?php

declare(strict_types=1);

namespace Modules\System\Actions;

use Illuminate\Support\Facades\Http;
use Modules\System\Contracts\ReleaseVerifier;
use Modules\System\Data\ReleaseManifestData;
use Modules\System\Services\SystemVersionResolver;
use RuntimeException;

final class CheckForUpdatesAction
{
    public function __construct(
        private readonly ReleaseVerifier $verifier,
        private readonly SystemVersionResolver $versionResolver,
    ) {}

    public function execute(): ReleaseManifestData
    {
        if (! $this->verifier->isConfigured()) {
            throw new RuntimeException('1-Click Updater is disabled: configure UPDATE_PUBLIC_KEY and UPDATE_CHANNEL_URL first.');
        }

        $channelUrl = trim((string) config('system.updater.channel_url', ''));
        $this->verifier->verifyAllowedUrl($channelUrl);

        $response = Http::withoutRedirecting()->timeout(15)->get($channelUrl);
        if (! $response->successful()) {
            throw new RuntimeException('Unable to fetch release manifest (HTTP '.$response->status().').');
        }

        /** @var array<string, mixed> $json */
        $json = is_array($response->json()) ? $response->json() : [];
        $manifest = ReleaseManifestData::fromArray($json);

        $currentVersion = $this->versionResolver->current();
        $this->verifier->verifyManifest($manifest, $currentVersion);

        return $manifest;
    }
}
