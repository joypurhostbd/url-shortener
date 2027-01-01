<?php

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\System\Actions\RunWebInstallAction;
use Modules\System\Services\InstallerState;
use Modules\System\Services\SafeEnvWriter;

afterEach(function (): void {
    $lock = app(InstallerState::class)->lockFilePath();
    if (is_file($lock)) {
        @unlink($lock);
    }
    config()->set('system.installer.install_token', '');
});

it('enforces .env key whitelist, rejects newline injection, and preserves existing keys atomically', function (): void {
    $tmpDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-env-test-'.bin2hex(random_bytes(4));
    mkdir($tmpDir, 0755, true);
    $envFile = $tmpDir.DIRECTORY_SEPARATOR.'.env';
    file_put_contents($envFile, "APP_NAME=OldApp\nAPP_ENV=local\nAPP_KEY=base64:preserved\n");

    try {
        $writer = new SafeEnvWriter;

        // Whitelisted keys update atomically and preserve APP_KEY / APP_ENV
        $writer->write($envFile, [
            'APP_NAME' => 'JoypurHost Shortener',
            'APP_URL' => 'https://sho.joypurhost.com',
        ]);

        $written = (string) file_get_contents($envFile);
        expect($written)->toContain('APP_NAME="JoypurHost Shortener"')
            ->and($written)->toContain('APP_URL=https://sho.joypurhost.com')
            ->and($written)->toContain('APP_ENV=local')
            ->and($written)->toContain('APP_KEY=base64:preserved')
            ->and(is_file($envFile.'.bak'))->toBeTrue();

        // Newline injection strictly rejected
        expect(fn () => $writer->write($envFile, ['APP_NAME' => "Safe\nAPP_DEBUG=true"]))
            ->toThrow(InvalidArgumentException::class, 'newline');

        // Non-whitelisted sensitive key strictly rejected
        expect(fn () => $writer->write($envFile, ['APP_KEY' => 'base64:hijacked']))
            ->toThrow(InvalidArgumentException::class, 'whitelist');

        // Malformed key rejected
        expect(fn () => $writer->write($envFile, ['bad-key!' => '123']))
            ->toThrow(InvalidArgumentException::class);
    } finally {
        @unlink($envFile);
        @unlink($envFile.'.bak');
        @rmdir($tmpDir);
    }
});

it('renders /install on fresh instance, enforces optional INSTALLER_TOKEN, provisions super-admin, and locks /install to 404', function (): void {
    $lockPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-lock-'.bin2hex(random_bytes(4)).'.lock';
    config()->set('system.installer.lock_file', $lockPath);

    try {
        // Optional bootstrap token enforcement
        config()->set('system.installer.install_token', 'bootstrap-secret-2027');
        $this->get('/install')->assertForbidden();
        $this->get('/install?token=wrong')->assertForbidden();
        $this->get('/install?token=bootstrap-secret-2027')
            ->assertOk()
            ->assertSee('Install '.config('app.name'));

        config()->set('system.installer.install_token', '');

        // Fresh instance: /install renders 200
        $this->get('/install')
            ->assertOk()
            ->assertSee('Complete Installation');

        // Weak password rejected
        expect(fn () => app(RunWebInstallAction::class)->execute(
            adminName: 'Root Admin',
            adminEmail: 'root@joypurhost.com',
            adminPassword: 'short',
            runMigrations: false,
        ))->toThrow(ValidationException::class);

        // Complete installation creates super-admin and writes lockfile
        $admin = app(RunWebInstallAction::class)->execute(
            adminName: 'Sizar Babu',
            adminEmail: 'sizar@joypurhost.com',
            adminPassword: 'SuperStrongPassword!2027',
            runMigrations: false,
        );

        expect($admin->hasRole(RoleName::SuperAdmin->value))->toBeTrue()
            ->and(is_file($lockPath))->toBeTrue();

        // Installer permanently locked -> 404
        $this->get('/install')->assertNotFound();
        $this->post('/install/complete', [])->assertNotFound();

        // Defense-in-depth: even if lockfile is deleted, existing super-admin still keeps /install locked (404)
        @unlink($lockPath);
        $this->get('/install')->assertNotFound();
        expect(User::role(RoleName::SuperAdmin->value)->count())->toBe(1);
    } finally {
        @unlink($lockPath);
    }
});
