<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Modules\System\Contracts\ProcessRunner;
use Modules\System\Data\SshKeyPairData;
use RuntimeException;

final class SshDeployKeyGenerator
{
    public function __construct(
        private readonly ProcessRunner $runner,
    ) {}

    public function generate(?string $comment = null, ?string $keyDir = null, ?string $previousPrivateKeyPath = null): SshKeyPairData
    {
        $dir = $keyDir ?? (string) config('system.git.key_dir', storage_path('app/private/git-deploy'));
        if (! is_dir($dir) && ! mkdir($dir, 0700, true) && ! is_dir($dir)) {
            throw new RuntimeException("Unable to create private deploy key directory: {$dir}");
        }

        if (DIRECTORY_SEPARATOR !== '\\' && ! chmod($dir, 0700)) {
            throw new RuntimeException("Unable to restrict permissions on deploy key directory: {$dir}");
        }

        $keyName = 'id_ed25519_'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(4));
        $privateKeyPath = $dir.DIRECTORY_SEPARATOR.$keyName;
        $publicKeyPath = $privateKeyPath.'.pub';
        $host = parse_url((string) config('app.url', 'localhost'), PHP_URL_HOST) ?: 'app';
        $safeComment = $comment !== null && trim($comment) !== ''
            ? (string) preg_replace('/[^A-Za-z0-9@._-]+/', '-', trim($comment))
            : 'deploy@'.$host;

        $result = $this->runner->run(
            command: ['ssh-keygen', '-t', 'ed25519', '-C', $safeComment, '-N', '', '-f', $privateKeyPath],
            cwd: null,
            env: null,
            timeout: 30,
        );

        if (! $result->isSuccessful() || ! is_file($privateKeyPath) || ! is_file($publicKeyPath)) {
            @unlink($privateKeyPath);
            @unlink($publicKeyPath);
            throw new RuntimeException('SSH deploy key generation failed: '.$result->combinedOutput());
        }

        if (DIRECTORY_SEPARATOR !== '\\' && ! chmod($privateKeyPath, 0600)) {
            @unlink($privateKeyPath);
            @unlink($publicKeyPath);
            throw new RuntimeException('Unable to set 0600 permissions on generated SSH private key.');
        }

        @chmod($publicKeyPath, 0644);

        $publicKey = trim((string) file_get_contents($publicKeyPath));
        $fpResult = $this->runner->run(['ssh-keygen', '-l', '-f', $publicKeyPath], null, null, 10);
        $fingerprint = '';
        if ($fpResult->isSuccessful()) {
            $parts = preg_split('/\s+/', trim($fpResult->output));
            $fingerprint = is_array($parts) && isset($parts[1]) ? $parts[1] : '';
        }

        // Remove superseded managed keypair inside $dir to prevent orphan private keys
        if ($previousPrivateKeyPath !== null && trim($previousPrivateKeyPath) !== '') {
            $realDir = realpath($dir);
            $realPrev = realpath($previousPrivateKeyPath);
            $realNew = realpath($privateKeyPath);
            if ($realDir !== false && $realPrev !== false && $realPrev !== $realNew && str_starts_with($realPrev, $realDir.DIRECTORY_SEPARATOR)) {
                @unlink($realPrev);
                @unlink($realPrev.'.pub');
            }
        }

        return new SshKeyPairData(
            publicKey: $publicKey,
            privateKeyPath: $privateKeyPath,
            fingerprint: $fingerprint,
            type: 'ed25519',
        );
    }
}
