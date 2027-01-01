<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\System\Contracts\ReleaseVerifier;
use Modules\System\Data\ReleaseManifestData;
use RuntimeException;

final class Ed25519ReleaseVerifier implements ReleaseVerifier
{
    public function __construct(
        private readonly UrlSafetyChecker $urlSafety,
    ) {}

    public function isConfigured(): bool
    {
        return $this->decodedPublicKey() !== null
            && trim((string) config('system.updater.channel_url', '')) !== '';
    }

    public function verifyAllowedUrl(string $url): void
    {
        $parsed = parse_url(trim($url));
        if (! is_array($parsed)) {
            throw new RuntimeException('Invalid release URL.');
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            throw new RuntimeException('Release URLs must use HTTPS with a valid hostname.');
        }

        if (isset($parsed['user']) || isset($parsed['pass'])) {
            throw new RuntimeException('Release URLs must not contain embedded credentials.');
        }

        if (isset($parsed['port']) && (int) $parsed['port'] !== 443) {
            throw new RuntimeException('Release URLs must use the standard HTTPS port (443).');
        }

        // Reject literal private/loopback/reserved IPs regardless of moderation toggles
        if (filter_var($host, FILTER_VALIDATE_IP) !== false
            && filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new RuntimeException('Release host cannot target a private or reserved IP address.');
        }

        // Independently guard against DNS rebinding / internal CNAMEs when DNS records exist
        $resolvedIps = @gethostbynamel($host);
        if (is_array($resolvedIps)) {
            foreach ($resolvedIps as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                    throw new RuntimeException("Release host [{$host}] resolves to a private or reserved IP address.");
                }
            }
        }

        $safety = $this->urlSafety->check($url);
        if (! $safety->allowed) {
            throw new RuntimeException('Release URL blocked by SSRF safety policy: '.($safety->reason ?? 'unsafe target'));
        }

        /** @var list<string> $allowedHosts */
        $allowedHosts = (array) config('system.updater.allowed_hosts', []);
        if ($allowedHosts === []) {
            $channelHost = strtolower((string) parse_url((string) config('system.updater.channel_url', ''), PHP_URL_HOST));
            if ($channelHost !== '') {
                $allowedHosts = [$channelHost];
            }
        }

        if ($allowedHosts === [] || ! in_array($host, $allowedHosts, true)) {
            throw new RuntimeException("Release host [{$host}] is not in UPDATE_ALLOWED_HOSTS.");
        }
    }

    public function verifyManifest(ReleaseManifestData $manifest, string $currentVersion): void
    {
        $pubKey = $this->decodedPublicKey();
        if ($pubKey === null || $pubKey === '') {
            throw new RuntimeException('Updater is disabled: UPDATE_PUBLIC_KEY is not configured or invalid.');
        }

        if ($manifest->version === '' || preg_match('/^\d+\.\d+\.\d+(?:-[A-Za-z0-9.]+)?$/', $manifest->version) !== 1) {
            throw new RuntimeException('Release manifest contains an invalid semantic version.');
        }

        // Strict anti-downgrade / anti-replay check
        if (! version_compare($manifest->version, $currentVersion, '>')) {
            throw new RuntimeException("Release version {$manifest->version} is not newer than installed version {$currentVersion}.");
        }

        if (! version_compare(PHP_VERSION, $manifest->minPhp, '>=')) {
            throw new RuntimeException("Release requires PHP >= {$manifest->minPhp} (current: ".PHP_VERSION.').');
        }

        if (preg_match('/^[a-f0-9]{64}$/', $manifest->sha256) !== 1) {
            throw new RuntimeException('Release manifest SHA-256 digest is malformed.');
        }

        $this->verifyAllowedUrl($manifest->downloadUrl);

        $sigBytes = base64_decode($manifest->signatureEd25519, true);
        if (! is_string($sigBytes) || $sigBytes === '' || strlen($sigBytes) !== SODIUM_CRYPTO_SIGN_BYTES) {
            throw new RuntimeException('Release manifest Ed25519 signature is missing or malformed.');
        }

        if (! sodium_crypto_sign_verify_detached($sigBytes, $manifest->canonicalMessage(), $pubKey)) {
            throw new RuntimeException('Ed25519 cryptographic signature verification failed.');
        }
    }

    public function verifyArchive(ReleaseManifestData $manifest, string $archivePath): void
    {
        if (! is_file($archivePath)) {
            throw new RuntimeException('Downloaded release archive does not exist.');
        }

        $maxBytes = max(1024, (int) config('system.updater.max_archive_bytes', 52428800));
        $size = filesize($archivePath);
        if ($size === false || $size === 0 || $size > $maxBytes) {
            throw new RuntimeException('Release archive size exceeds safety bounds.');
        }

        $actualSha256 = hash_file('sha256', $archivePath);
        if (! is_string($actualSha256) || ! hash_equals(strtolower($manifest->sha256), strtolower($actualSha256))) {
            throw new RuntimeException('Release archive SHA-256 checksum mismatch.');
        }
    }

    private function decodedPublicKey(): ?string
    {
        $raw = trim((string) config('system.updater.public_key', ''));
        if ($raw === '') {
            return null;
        }

        $decoded = base64_decode($raw, true);
        if (is_string($decoded) && strlen($decoded) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return $decoded;
        }

        if (ctype_xdigit($raw) && strlen($raw) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES * 2) {
            $bin = hex2bin($raw);

            return is_string($bin) && strlen($bin) === SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES ? $bin : null;
        }

        return null;
    }
}
