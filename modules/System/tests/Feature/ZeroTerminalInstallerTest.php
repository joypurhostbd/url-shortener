<?php

use Modules\System\Services\InstallerState;

afterEach(function (): void {
    $lock = app(InstallerState::class)->lockFilePath();
    if (is_file($lock)) {
        @unlink($lock);
    }
});

it('generates APP_KEY, preserves existing APP_KEY, and rejects DSN/env injection in Stage 1 web_installer.php', function (): void {
    if (! defined('JPH_INSTALLER_LIBRARY_ONLY')) {
        define('JPH_INSTALLER_LIBRARY_ONLY', true);
    }
    require_once base_path('bootstrap/web_installer.php');

    $tmpDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-stage1-'.bin2hex(random_bytes(4));
    mkdir($tmpDir.DIRECTORY_SEPARATOR.'storage', 0755, true);
    mkdir($tmpDir.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache', 0755, true);
    file_put_contents($tmpDir.DIRECTORY_SEPARATOR.'.env.example', "APP_NAME=Example\nAPP_KEY=\nDB_HOST=127.0.0.1\n");

    try {
        // 1. Requirements check passes on valid writable temp skeleton
        $checks = jph_installer_check_requirements($tmpDir);
        expect($checks)->not->toBeEmpty()
            ->and(collect($checks)->every(static fn (array $c): bool => $c['passed']))->toBeTrue();

        // 2. First write creates .env from .env.example and auto-generates 32-byte base64 APP_KEY
        jph_installer_write_env($tmpDir, [
            'APP_NAME' => 'Go JoypurHost',
            'APP_URL' => 'https://go.joypurhost.com',
            'DB_DATABASE' => 'jph_shortener',
            'CACHE_STORE' => 'file',
        ]);

        $envContent = (string) file_get_contents($tmpDir.DIRECTORY_SEPARATOR.'.env');
        expect($envContent)->toContain('APP_NAME="Go JoypurHost"')
            ->and($envContent)->toContain('APP_URL=https://go.joypurhost.com')
            ->and($envContent)->toContain('DB_DATABASE=jph_shortener')
            ->and($envContent)->toContain('CACHE_STORE=file')
            ->and(preg_match('/^APP_KEY=base64:([A-Za-z0-9+\/=]{40,})/m', $envContent, $keyMatch))->toBe(1)
            ->and(strlen((string) base64_decode($keyMatch[1], true)))->toBe(32);

        $firstAppKey = 'APP_KEY=base64:'.$keyMatch[1];

        // 3. Subsequent write MUST preserve the existing APP_KEY even if caller passes APP_KEY
        jph_installer_write_env($tmpDir, [
            'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
            'APP_NAME' => 'Updated Name',
        ]);
        $envContent2 = (string) file_get_contents($tmpDir.DIRECTORY_SEPARATOR.'.env');
        expect($envContent2)->toContain($firstAppKey);

        // 4. Newline injection & unwhitelisted keys strictly rejected
        expect(fn () => jph_installer_write_env($tmpDir, ['APP_NAME' => "Bad\nAPP_DEBUG=true"]))
            ->toThrow(InvalidArgumentException::class);
        expect(fn () => jph_installer_write_env($tmpDir, ['UPDATE_PUBLIC_KEY' => 'hijack']))
            ->toThrow(InvalidArgumentException::class);

        // 5. PDO DSN injection & invalid port strictly rejected
        expect(jph_installer_test_pdo('127.0.0.1;unix_socket=/tmp/evil', 3306, 'db', 'user', 'pass')['ok'])->toBeFalse()
            ->and(jph_installer_test_pdo('127.0.0.1', 3306, 'db;charset=evil', 'user', 'pass')['ok'])->toBeFalse()
            ->and(jph_installer_test_pdo('127.0.0.1', 99999, 'db', 'user', 'pass')['ok'])->toBeFalse();

        // 6. Redis test rejects invalid port cleanly
        expect(jph_installer_test_redis('127.0.0.1', 99999)['ok'])->toBeFalse();
    } finally {
        @unlink($tmpDir.DIRECTORY_SEPARATOR.'.env');
        @unlink($tmpDir.DIRECTORY_SEPARATOR.'.env.example');
        @rmdir($tmpDir.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache');
        @rmdir($tmpDir.DIRECTORY_SEPARATOR.'bootstrap');
        @rmdir($tmpDir.DIRECTORY_SEPARATOR.'storage');
        @rmdir($tmpDir);
    }
});

it('renders Stage 2 /install cleanly with DB readiness indicator', function (): void {
    $lockPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-zlock-'.bin2hex(random_bytes(4)).'.lock';
    config()->set('system.installer.lock_file', $lockPath);

    $this->get('/install')
        ->assertOk()
        ->assertSee('Stage 2 of 2')
        ->assertSee('Database Connectivity');
});
