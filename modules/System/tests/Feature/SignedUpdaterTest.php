<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Http;
use Modules\System\Actions\ApplySignedUpdateAction;
use Modules\System\Actions\CheckForUpdatesAction;
use Modules\System\Data\ReleaseManifestData;
use Modules\System\Enums\UpdateStatus;
use Modules\System\Services\SafeZipArchiveExtractor;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->versionFile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-ver-'.bin2hex(random_bytes(4)).'.txt';
    config()->set('system.version_file', $this->versionFile);
});

afterEach(function (): void {
    if (isset($this->versionFile) && is_file($this->versionFile)) {
        @unlink($this->versionFile);
    }
});

/**
 * Helper to create a ZIP file containing given relative paths => contents.
 *
 * @param  array<string, string>  $files
 */
function buildTestZip(array $files): string
{
    $zipPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-rel-'.bin2hex(random_bytes(5)).'.zip';
    $zip = new ZipArchive;
    $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }
    $zip->close();

    return $zipPath;
}

it('verifies Ed25519 signature including download_url, rejects tampered/downgrade/Zip-Slip archives, applies update, advances installed version, and auto-rolls back on failure', function (): void {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleName::SuperAdmin->value);

    $regularAdmin = User::factory()->create();
    $regularAdmin->assignRole(RoleName::Admin->value);

    // Fail-closed when UPDATE_PUBLIC_KEY is empty
    config()->set('system.updater.public_key', '');
    config()->set('system.updater.channel_url', '');
    expect(fn () => app(CheckForUpdatesAction::class)->execute())
        ->toThrow(RuntimeException::class, 'disabled');

    // Generate real Ed25519 keypair via ext-sodium
    $keypair = sodium_crypto_sign_keypair();
    $publicKey = sodium_crypto_sign_publickey($keypair);
    $secretKey = sodium_crypto_sign_secretkey($keypair);

    config()->set('system.version', '1.0.0');
    config()->set('system.updater.public_key', base64_encode($publicKey));
    config()->set('system.updater.channel_url', 'https://releases.joypurhost.com/manifest.json');
    config()->set('system.updater.allowed_hosts', ['releases.joypurhost.com']);

    $zipPath = buildTestZip([
        'app/Version.txt' => 'v1.1.0-updated',
        'app/NewFeature.txt' => 'brand-new-file',
    ]);
    $zipBytes = (string) file_get_contents($zipPath);
    $sha256 = (string) hash_file('sha256', $zipPath);

    $baseManifest = new ReleaseManifestData(
        version: '1.1.0',
        downloadUrl: 'https://releases.joypurhost.com/release-1.1.0.zip',
        sha256: $sha256,
        signatureEd25519: '',
        minPhp: '8.6.0',
        releaseNotes: 'Security & performance improvements',
    );
    $validSig = base64_encode(sodium_crypto_sign_detached($baseManifest->canonicalMessage(), $secretKey));

    $signedManifest = new ReleaseManifestData(
        version: '1.1.0',
        downloadUrl: 'https://releases.joypurhost.com/release-1.1.0.zip',
        sha256: $sha256,
        signatureEd25519: $validSig,
        minPhp: '8.6.0',
        releaseNotes: 'Security & performance improvements',
    );

    // Prepare isolated target root directory (never touches real repo files)
    $targetRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-root-'.bin2hex(random_bytes(5));
    mkdir($targetRoot.DIRECTORY_SEPARATOR.'app', 0755, true);
    file_put_contents($targetRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Version.txt', 'v1.0.0-original');

    try {
        // 1. Regular admin (non-super-admin) is forbidden from applying updates
        expect(fn () => app(ApplySignedUpdateAction::class)->execute($regularAdmin, $signedManifest, $targetRoot, static function (): void {}))
            ->toThrow(AuthorizationException::class);

        // 2. Downgrade / same version rejected even with valid signature
        $downgradeManifest = new ReleaseManifestData('1.0.0', 'https://releases.joypurhost.com/release-1.0.0.zip', $sha256, '', '8.6.0');
        $downgradeSig = base64_encode(sodium_crypto_sign_detached($downgradeManifest->canonicalMessage(), $secretKey));
        $signedDowngrade = new ReleaseManifestData('1.0.0', 'https://releases.joypurhost.com/release-1.0.0.zip', $sha256, $downgradeSig, '8.6.0');

        expect(fn () => app(ApplySignedUpdateAction::class)->execute($superAdmin, $signedDowngrade, $targetRoot, static function (): void {}))
            ->toThrow(RuntimeException::class, 'not newer');

        // 3. Tampered download_url rejected by Ed25519 v2 canonical signature
        $tamperedUrlManifest = new ReleaseManifestData(
            version: '1.1.0',
            downloadUrl: 'https://releases.joypurhost.com/other-payload.zip',
            sha256: $sha256,
            signatureEd25519: $validSig,
            minPhp: '8.6.0',
            releaseNotes: 'Security & performance improvements',
        );
        expect(fn () => app(ApplySignedUpdateAction::class)->execute($superAdmin, $tamperedUrlManifest, $targetRoot, static function (): void {}))
            ->toThrow(RuntimeException::class, 'signature verification failed');

        // 4. Tampered archive bytes rejected by SHA-256 check
        Http::fake([
            'https://releases.joypurhost.com/release-1.1.0.zip' => Http::sequence()
                ->push('tampered-zip-payload', 200)
                ->push($zipBytes, 200)
                ->push($zipBytes, 200),
            'https://releases.joypurhost.com/manifest.json' => Http::response([
                'version' => '1.1.0',
                'download_url' => 'https://releases.joypurhost.com/release-1.1.0.zip',
                'sha256' => $sha256,
                'signature_ed25519' => $validSig,
                'min_php' => '8.6.0',
                'release_notes' => 'Security & performance improvements',
            ], 200),
        ]);

        // Manifest check succeeds
        $checked = app(CheckForUpdatesAction::class)->execute();
        expect($checked->version)->toBe('1.1.0');

        expect(fn () => app(ApplySignedUpdateAction::class)->execute($superAdmin, $signedManifest, $targetRoot, static function (): void {}))
            ->toThrow(RuntimeException::class, 'SHA-256 checksum mismatch');

        // 5. Post-overlay failure triggers AUTOMATIC ROLLBACK restoring original files & deleting new files
        try {
            app(ApplySignedUpdateAction::class)->execute(
                $superAdmin,
                $signedManifest,
                $targetRoot,
                static function (): void {
                    throw new RuntimeException('Simulated post-update migration failure');
                },
            );
            $this->fail('Expected exception was not thrown.');
        } catch (RuntimeException $e) {
            expect($e->getMessage())->toBe('Simulated post-update migration failure');
        }

        expect(file_get_contents($targetRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Version.txt'))->toBe('v1.0.0-original')
            ->and(is_file($targetRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'NewFeature.txt'))->toBeFalse();

        // 6. Valid signed update succeeds cleanly and advances authoritative installed version (blocks replay!)
        $log = app(ApplySignedUpdateAction::class)->execute($superAdmin, $signedManifest, $targetRoot, static function (): void {});
        expect($log->status)->toBe(UpdateStatus::Completed)
            ->and(file_get_contents($targetRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Version.txt'))->toBe('v1.1.0-updated')
            ->and(file_get_contents($targetRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'NewFeature.txt'))->toBe('brand-new-file');

        // Replaying the same v1.1.0 manifest is now blocked by anti-downgrade even if config('system.version') is reset to 1.0.0
        config()->set('system.version', '1.0.0');
        expect(fn () => app(ApplySignedUpdateAction::class)->execute($superAdmin, $signedManifest, $targetRoot, static function (): void {}))
            ->toThrow(RuntimeException::class, 'not newer');

        // 7. Zip-Slip traversal and .env overwrite are strictly blocked by SafeZipArchiveExtractor
        $zipSlipPath = buildTestZip(['../evil.php' => '<?php phpinfo();']);
        $envOverwritePath = buildTestZip(['.env' => 'APP_DEBUG=true']);
        $extractor = new SafeZipArchiveExtractor;
        $stage = $targetRoot.DIRECTORY_SEPARATOR.'stage';

        expect(fn () => $extractor->extractSafely($zipSlipPath, $stage))
            ->toThrow(RuntimeException::class, 'Path traversal');
        expect(fn () => $extractor->extractSafely($envOverwritePath, $stage))
            ->toThrow(RuntimeException::class, 'Protected path');

        @unlink($zipSlipPath);
        @unlink($envOverwritePath);
    } finally {
        @unlink($zipPath);
        @unlink($targetRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'Version.txt');
        @unlink($targetRoot.DIRECTORY_SEPARATOR.'app'.DIRECTORY_SEPARATOR.'NewFeature.txt');
        @rmdir($targetRoot.DIRECTORY_SEPARATOR.'app');
        @rmdir($targetRoot);
    }
});
