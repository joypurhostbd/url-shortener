<?php

declare(strict_types=1);

namespace Modules\System\Console\Commands;

use Illuminate\Console\Command;
use Modules\System\Data\ReleaseManifestData;

final class SignReleaseCommand extends Command
{
    protected $signature = 'system:sign-release
        {archive : Path to the release ZIP archive}
        {--release-version= : Semantic version (e.g. 1.1.0)}
        {--download-url= : HTTPS URL where the archive will be hosted}
        {--private-key-file= : Path to base64-encoded 64-byte Ed25519 secret key}
        {--min-php=8.6.0 : Minimum PHP version required}
        {--notes= : Release notes summary}';

    protected $description = 'Sign a JoypurHost release ZIP archive with Ed25519 and emit manifest JSON.';

    public function handle(): int
    {
        $archive = (string) $this->argument('archive');
        $version = trim((string) $this->option('release-version'));
        $downloadUrl = trim((string) $this->option('download-url'));
        $keyFile = trim((string) $this->option('private-key-file'));
        $minPhp = trim((string) $this->option('min-php'));
        $notes = trim((string) $this->option('notes'));

        if (! is_file($archive) || $version === '' || $downloadUrl === '' || ! is_file($keyFile)) {
            $this->error('Required: valid archive path, --release-version, --download-url, and --private-key-file.');

            return self::FAILURE;
        }

        $secretKey = base64_decode(trim((string) file_get_contents($keyFile)), true);
        if (! is_string($secretKey) || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            $this->error('Private key file must contain a base64-encoded 64-byte Ed25519 secret key.');

            return self::FAILURE;
        }

        $sha256 = (string) hash_file('sha256', $archive);
        $manifest = new ReleaseManifestData(
            version: $version,
            downloadUrl: $downloadUrl,
            sha256: $sha256,
            signatureEd25519: '',
            minPhp: $minPhp,
            releaseNotes: $notes,
        );

        $sig = base64_encode(sodium_crypto_sign_detached($manifest->canonicalMessage(), $secretKey));

        $output = json_encode([
            'version' => $manifest->version,
            'download_url' => $manifest->downloadUrl,
            'sha256' => $manifest->sha256,
            'signature_ed25519' => $sig,
            'min_php' => $manifest->minPhp,
            'release_notes' => $manifest->releaseNotes,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        $this->line($output);

        return self::SUCCESS;
    }
}
