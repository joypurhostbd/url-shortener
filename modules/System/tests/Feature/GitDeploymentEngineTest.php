<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Modules\System\Actions\RollbackGitDeploymentAction;
use Modules\System\Actions\TriggerGitDeploymentAction;
use Modules\System\Contracts\GitEngine;
use Modules\System\Contracts\ProcessRunner;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Enums\DeploymentTrigger;
use Modules\System\Enums\GitDeployStrategy;
use Modules\System\Models\SystemGitDeployment;
use Modules\System\Services\DeploymentStateMachine;
use Modules\System\Services\GitSettings;
use Modules\System\Services\SshDeployKeyGenerator;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
});

afterEach(function (): void {
    config()->set('system.git.base_path', '');
});

/**
 * Recursively clean up a temporary test directory (including read-only .git objects on Windows).
 */
function purgeTempGitDir(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }

    $items = scandir($dir);
    if (! is_array($items)) {
        return;
    }

    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $dir.DIRECTORY_SEPARATOR.$item;
        if (is_link($path)) {
            @unlink($path) || @rmdir($path);
        } elseif (is_dir($path)) {
            purgeTempGitDir($path);
        } else {
            @chmod($path, 0666);
            @unlink($path);
        }
    }

    @chmod($dir, 0777);
    @rmdir($dir);
}

it('validates git URLs/refs against argument injection, SSRF private IPs, leading-dash SSH hosts, and state machine rules', function (): void {
    $git = app(GitEngine::class);

    // Valid URLs & refs pass
    $git->validateRepositoryUrl('https://github.com/joypurhostbd/url-shortener.git');
    $git->validateRepositoryUrl('git@github.com:joypurhostbd/url-shortener.git');
    $git->validateRef('main');
    $git->validateRef('release/v1.2.0');

    // Injection, SSRF & untrimmed payloads strictly rejected
    expect(fn () => $git->validateRepositoryUrl('--upload-pack=evil'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $git->validateRepositoryUrl('git@-V:org/repo.git'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $git->validateRepositoryUrl('https://127.0.0.1/org/repo.git'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $git->validateRepositoryUrl('https://169.254.169.254/latest/meta-data'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $git->validateRepositoryUrl('http://insecure.example.com/repo.git'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $git->validateRef('--delete'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $git->validateRef('../escape'))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $git->validateRef("main\n"))
        ->toThrow(InvalidArgumentException::class);

    // State machine transition checks
    $sm = new DeploymentStateMachine;
    expect($sm->canTransition(DeploymentStatus::Queued, DeploymentStatus::Preparing))->toBeTrue()
        ->and($sm->canTransition(DeploymentStatus::Preparing, DeploymentStatus::Running))->toBeTrue()
        ->and($sm->canTransition(DeploymentStatus::Active, DeploymentStatus::Running))->toBeFalse()
        ->and($sm->canTransition(DeploymentStatus::Failed, DeploymentStatus::Active))->toBeFalse();
});

it('executes real in-place fast-forward deployment, rejects dirty trees, and rolls back cleanly without detached HEAD', function (): void {
    $runner = app(ProcessRunner::class);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleName::SuperAdmin->value);

    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-git-inplace-'.bin2hex(random_bytes(4));
    $bareDir = $root.DIRECTORY_SEPARATOR.'remote.git';
    $seedDir = $root.DIRECTORY_SEPARATOR.'seed';
    $appDir = $root.DIRECTORY_SEPARATOR.'app';

    mkdir($bareDir, 0755, true);
    mkdir($seedDir, 0755, true);

    try {
        expect($runner->run(['git', 'init', '--bare', '--initial-branch=main', $bareDir])->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'clone', $bareDir, $seedDir])->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'config', 'user.email', 'ci@joypurhost.test'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'config', 'user.name', 'JoypurHost CI'], $seedDir)->isSuccessful())->toBeTrue();

        // Commit v1
        file_put_contents($seedDir.DIRECTORY_SEPARATOR.'version.txt', 'v1.0.0');
        expect($runner->run(['git', 'add', 'version.txt'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'commit', '-m', 'Initial v1.0.0'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'push', '-u', 'origin', 'main'], $seedDir)->isSuccessful())->toBeTrue();

        // Clone v1 into target app directory
        expect($runner->run(['git', 'clone', '--branch', 'main', $bareDir, $appDir])->isSuccessful())->toBeTrue();

        // Push v2 to bare remote
        file_put_contents($seedDir.DIRECTORY_SEPARATOR.'version.txt', 'v2.0.0');
        expect($runner->run(['git', 'add', 'version.txt'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'commit', '-m', 'Release v2.0.0'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'push', 'origin', 'main'], $seedDir)->isSuccessful())->toBeTrue();

        // Infrastructure-owned base_path via config + GitSettings
        config()->set('system.git.base_path', $appDir);
        app(GitSettings::class)->save([
            'enabled' => true,
            'repository_url' => $bareDir,
            'branch' => 'main',
            'strategy' => GitDeployStrategy::InPlace->value,
            'run_composer' => false,
            'run_npm_build' => false,
            'run_migrations' => false,
            'run_optimize' => false,
            'run_queue_restart' => false,
        ]);

        // Dirty tree must fail safely
        file_put_contents($appDir.DIRECTORY_SEPARATOR.'untracked.tmp', 'dirty');
        expect(fn () => app(TriggerGitDeploymentAction::class)->execute($superAdmin, DeploymentTrigger::Manual, 'main', true))
            ->toThrow(RuntimeException::class, 'uncommitted changes');
        @unlink($appDir.DIRECTORY_SEPARATOR.'untracked.tmp');

        // Clean tree fast-forwards cleanly to v2.0.0
        $deployV2 = app(TriggerGitDeploymentAction::class)->execute($superAdmin, DeploymentTrigger::Manual, 'main', true);
        expect($deployV2->status)->toBe(DeploymentStatus::Active)
            ->and(file_get_contents($appDir.DIRECTORY_SEPARATOR.'version.txt'))->toBe('v2.0.0')
            ->and($deployV2->steps()->count())->toBeGreaterThanOrEqual(4);

        // Push v3 and deploy v3
        file_put_contents($seedDir.DIRECTORY_SEPARATOR.'version.txt', 'v3.0.0');
        expect($runner->run(['git', 'add', 'version.txt'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'commit', '-m', 'Release v3.0.0'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'push', 'origin', 'main'], $seedDir)->isSuccessful())->toBeTrue();

        $deployV3 = app(TriggerGitDeploymentAction::class)->execute($superAdmin, DeploymentTrigger::Manual, 'main', true);
        expect($deployV3->status)->toBe(DeploymentStatus::Active)
            ->and(file_get_contents($appDir.DIRECTORY_SEPARATOR.'version.txt'))->toBe('v3.0.0');

        // 1-Click Rollback back to v2.0.0 stays attached on branch `main` (not detached HEAD)
        $rollback = app(RollbackGitDeploymentAction::class)->execute($superAdmin, $deployV2, true);
        $currentBranch = trim($runner->run(['git', 'rev-parse', '--abbrev-ref', 'HEAD'], $appDir)->output);
        expect($rollback->status)->toBe(DeploymentStatus::Active)
            ->and($rollback->trigger_type)->toBe(DeploymentTrigger::Rollback)
            ->and($currentBranch)->toBe('main')
            ->and(file_get_contents($appDir.DIRECTORY_SEPARATOR.'version.txt'))->toBe('v2.0.0');
    } finally {
        purgeTempGitDir($root);
    }
});

it('executes atomic symlink release deployments with shared/.env, real retention pruning, path-traversal guard, and rollback', function (): void {
    $runner = app(ProcessRunner::class);
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleName::SuperAdmin->value);

    $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-git-atomic-'.bin2hex(random_bytes(4));
    $bareDir = $root.DIRECTORY_SEPARATOR.'remote.git';
    $seedDir = $root.DIRECTORY_SEPARATOR.'seed';
    $deployRoot = $root.DIRECTORY_SEPARATOR.'deploy';
    $sharedDir = $deployRoot.DIRECTORY_SEPARATOR.'shared';

    mkdir($bareDir, 0755, true);
    mkdir($seedDir, 0755, true);
    mkdir($sharedDir.DIRECTORY_SEPARATOR.'storage', 0755, true);
    file_put_contents($sharedDir.DIRECTORY_SEPARATOR.'.env', "APP_NAME=AtomicTest\n");

    try {
        expect($runner->run(['git', 'init', '--bare', '--initial-branch=main', $bareDir])->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'clone', $bareDir, $seedDir])->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'config', 'user.email', 'ci@joypurhost.test'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'config', 'user.name', 'JoypurHost CI'], $seedDir)->isSuccessful())->toBeTrue();

        file_put_contents($seedDir.DIRECTORY_SEPARATOR.'release.txt', 'atomic-v1');
        expect($runner->run(['git', 'add', 'release.txt'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'commit', '-m', 'Atomic v1'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'push', '-u', 'origin', 'main'], $seedDir)->isSuccessful())->toBeTrue();

        config()->set('system.git.base_path', $deployRoot);
        app(GitSettings::class)->save([
            'enabled' => true,
            'repository_url' => $bareDir,
            'branch' => 'main',
            'strategy' => GitDeployStrategy::AtomicSymlink->value,
            'run_composer' => false,
            'run_npm_build' => false,
            'run_migrations' => false,
            'run_optimize' => false,
            'run_queue_restart' => false,
            'keep_releases' => 2,
        ]);

        $rel1 = app(TriggerGitDeploymentAction::class)->execute($superAdmin, DeploymentTrigger::Manual, 'main', true);
        expect($rel1->status)->toBe(DeploymentStatus::Active)
            ->and($rel1->release_path)->not->toBeNull()
            ->and(is_file((string) $rel1->release_path.DIRECTORY_SEPARATOR.'.env'))->toBeTrue()
            ->and(file_get_contents((string) $rel1->release_path.DIRECTORY_SEPARATOR.'release.txt'))->toBe('atomic-v1');

        // Push v2 & deploy second release
        file_put_contents($seedDir.DIRECTORY_SEPARATOR.'release.txt', 'atomic-v2');
        expect($runner->run(['git', 'add', 'release.txt'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'commit', '-m', 'Atomic v2'], $seedDir)->isSuccessful())->toBeTrue();
        expect($runner->run(['git', 'push', 'origin', 'main'], $seedDir)->isSuccessful())->toBeTrue();

        $rel2 = app(TriggerGitDeploymentAction::class)->execute($superAdmin, DeploymentTrigger::Manual, 'main', true);
        expect($rel2->status)->toBe(DeploymentStatus::Active)
            ->and($rel2->release_path)->not->toBe($rel1->release_path);

        // Rollback atomically to release 1 (records from_commit too)
        $rb = app(RollbackGitDeploymentAction::class)->execute($superAdmin, $rel1, true);
        expect($rb->status)->toBe(DeploymentStatus::Active)
            ->and($rb->from_commit)->toBe($rel2->to_commit)
            ->and(realpath((string) $rb->release_path))->toBe(realpath((string) $rel1->release_path));

        // Prefix-bypass path traversal (releases_evil) strictly rejected on rollback
        $evilSibling = $deployRoot.DIRECTORY_SEPARATOR.'releases_evil';
        mkdir($evilSibling, 0755, true);
        $forged = SystemGitDeployment::query()->create([
            'trigger_type' => DeploymentTrigger::Manual,
            'strategy' => GitDeployStrategy::AtomicSymlink,
            'branch' => 'main',
            'to_commit' => $rel1->to_commit,
            'release_path' => $evilSibling,
            'status' => DeploymentStatus::Active,
        ]);

        expect(fn () => app(RollbackGitDeploymentAction::class)->execute($superAdmin, $forged, true))
            ->toThrow(RuntimeException::class, 'no longer exists inside releases/');

        // Push v3 & verify retention pruning genuinely removes expired releases beyond keep_releases=2
        $oldestDir = $deployRoot.DIRECTORY_SEPARATOR.'releases'.DIRECTORY_SEPARATOR.'20200101000000-000000';
        mkdir($oldestDir, 0755, true);
        $rel3 = app(TriggerGitDeploymentAction::class)->execute($superAdmin, DeploymentTrigger::Manual, 'main', true);
        expect($rel3->status)->toBe(DeploymentStatus::Active)
            ->and(is_dir($oldestDir))->toBeFalse();
    } finally {
        purgeTempGitDir($root);
    }
});

it('generates an Ed25519 SSH deploy keypair and cleans up superseded keypair on rotation', function (): void {
    $keyDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jph-ssh-gen-'.bin2hex(random_bytes(4));

    try {
        $gen = app(SshDeployKeyGenerator::class);
        $pair1 = $gen->generate('test@joypurhost', $keyDir);
        expect($pair1->publicKey)->toStartWith('ssh-ed25519 ')
            ->and($pair1->fingerprint)->toStartWith('SHA256:')
            ->and(is_file($pair1->privateKeyPath))->toBeTrue();

        $pair2 = $gen->generate('test@joypurhost', $keyDir, $pair1->privateKeyPath);
        expect(is_file($pair2->privateKeyPath))->toBeTrue()
            ->and(is_file($pair1->privateKeyPath))->toBeFalse();
    } finally {
        purgeTempGitDir($keyDir);
    }
});
