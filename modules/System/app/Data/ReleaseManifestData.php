<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class ReleaseManifestData
{
    public function __construct(
        public string $version,
        public string $downloadUrl,
        public string $sha256,
        public string $signatureEd25519,
        public string $minPhp,
        public string $releaseNotes = '',
    ) {}

    public function canonicalMessage(): string
    {
        return implode("\n", [
            'jph-release-v2',
            $this->version,
            strtolower($this->sha256),
            $this->minPhp,
            $this->downloadUrl,
            hash('sha256', $this->releaseNotes),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            version: trim((string) ($data['version'] ?? '')),
            downloadUrl: trim((string) ($data['download_url'] ?? '')),
            sha256: strtolower(trim((string) ($data['sha256'] ?? ''))),
            signatureEd25519: trim((string) ($data['signature_ed25519'] ?? '')),
            minPhp: trim((string) ($data['min_php'] ?? '8.6.0')),
            releaseNotes: trim((string) ($data['release_notes'] ?? '')),
        );
    }
}
