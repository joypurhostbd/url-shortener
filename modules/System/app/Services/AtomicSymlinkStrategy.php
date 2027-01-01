<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Modules\System\Contracts\GitDeploymentStrategy;
use Modules\System\Contracts\GitEngine;
use Modules\System\Contracts\ProcessRunner;
use Modules\System\Enums\GitDeployStrategy;
use Modules\System\Models\SystemGitDeployment;
use RuntimeException;

final class AtomicSymlinkStrategy implements GitDeploymentStrategy
{
    public function __construct(
        private readonly GitEngine $git,
        private readonly ProcessRunner $runner,
        private readonly LaravelPipelineAdapter $pipeline,
        private readonly GitSettings $settings,
    ) {}

    public function strategy(): GitDeployStrategy
    {
        return GitDeployStrategy::AtomicSymlink;
    }

    public function deploy(SystemGitDeployment $deployment, callable $recordStep): void
    {
        $basePath = rtrim($this->settings->basePath(), '/\\');
        $repoUrl = $this->settings->repositoryUrl();
        $branch = $deployment->branch;
        $keyPath = $this->settings->sshPrivateKeyPath();

        if ($repoUrl === '') {
            throw new RuntimeException('Git repository URL must be configured before running atomic symlink deployments.');
        }

        $this->git->validateRepositoryUrl($repoUrl);
        $this->git->validateRef($branch);

        $releasesDir = $basePath.DIRECTORY_SEPARATOR.'releases';
        $sharedDir = $basePath.DIRECTORY_SEPARATOR.'shared';
        $currentLink = $basePath.DIRECTORY_SEPARATOR.'current';
        $releaseId = now()->format('YmdHis').'-'.bin2hex(random_bytes(3));
        $releasePath = $releasesDir.DIRECTORY_SEPARATOR.$releaseId;

        $previousTarget = $this->resolveCurrentReleaseTarget($basePath, $currentLink);
        $activated = false;

        try {
            $recordStep('prepare_skeleton', 'Prepare Releases & Shared Directories', 'preflight', function () use ($basePath, $releasesDir, $sharedDir, $deployment, $previousTarget): array {
                foreach ([$basePath, $releasesDir, $sharedDir] as $dir) {
                    if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
                        throw new RuntimeException("Unable to create release directory: {$dir}");
                    }
                }

                $minFree = max(10485760, (int) config('system.git.min_free_bytes', 52428800));
                $free = @disk_free_space($basePath);
                if ($free !== false && $free < $minFree) {
                    throw new RuntimeException('Insufficient free disk space for new release.');
                }

                if ($previousTarget !== null && is_dir($previousTarget) && is_dir($previousTarget.DIRECTORY_SEPARATOR.'.git')) {
                    try {
                        $prevHead = $this->git->headCommit($previousTarget);
                        $deployment->forceFill(['from_commit' => $prevHead->hash])->save();
                    } catch (\Throwable) {
                        // Previous release may not carry git metadata
                    }
                }

                return ['exit_code' => 0, 'output' => "Skeleton ready at {$basePath}"];
            });

            $recordStep('git_clone', "Clone Branch [{$branch}] into Release [{$releaseId}]", 'git', function () use ($repoUrl, $releasePath, $branch, $keyPath, $deployment): array {
                $buffer = '';
                $this->git->cloneBranch($repoUrl, $releasePath, $branch, 1, $keyPath, static function (string $type, string $chunk) use (&$buffer): void {
                    $buffer .= $chunk;
                });

                $head = $this->git->headCommit($releasePath);
                $deployment->forceFill([
                    'to_commit' => $head->hash,
                    'commit_message' => mb_substr($head->message, 0, 500),
                    'commit_author' => mb_substr($head->authorName, 0, 191),
                    'release_path' => $releasePath,
                ])->save();

                return ['exit_code' => 0, 'output' => trim($buffer."\nCloned {$head->shortHash}: {$head->message}")];
            });

            $recordStep('link_shared', 'Link Shared .env and storage/', 'release', function () use ($releasePath, $sharedDir): array {
                $linked = [];

                $sharedEnv = $sharedDir.DIRECTORY_SEPARATOR.'.env';
                $targetEnv = $releasePath.DIRECTORY_SEPARATOR.'.env';
                if (is_file($sharedEnv)) {
                    if (is_file($targetEnv) || is_link($targetEnv)) {
                        @unlink($targetEnv);
                    }
                    $this->createLink($sharedEnv, $targetEnv, false);
                    $linked[] = '.env';
                }

                $sharedStorage = $sharedDir.DIRECTORY_SEPARATOR.'storage';
                $targetStorage = $releasePath.DIRECTORY_SEPARATOR.'storage';
                if (is_dir($sharedStorage)) {
                    if (is_link($targetStorage)) {
                        @unlink($targetStorage);
                    } elseif (is_dir($targetStorage)) {
                        $this->deleteDirectory($targetStorage);
                    }
                    $this->createLink($sharedStorage, $targetStorage, true);
                    $linked[] = 'storage/';
                }

                return ['exit_code' => 0, 'output' => $linked === [] ? 'No shared resources present to link.' : 'Linked: '.implode(', ', $linked)];
            });

            foreach ($this->pipeline->buildPreActivationSteps($releasePath) as $step) {
                $recordStep($step->key, $step->name, $step->type, function () use ($step, $releasePath): array {
                    $result = $this->runner->run($step->command, $releasePath, $step->env, $step->timeout);
                    if (! $result->isSuccessful() && ! $step->continueOnFailure) {
                        throw new RuntimeException("Pipeline step [{$step->name}] failed (exit {$result->exitCode}): ".$result->combinedOutput());
                    }

                    return ['exit_code' => $result->exitCode, 'output' => $result->combinedOutput()];
                });
            }

            $recordStep('activate_symlink', 'Atomically Switch Current Symlink & Verify Health', 'activate', function () use ($basePath, $releasePath, $previousTarget, &$activated): array {
                $this->switchCurrentLink($basePath, $releasePath);

                if (! $this->pipeline->healthCheck($releasePath)) {
                    if ($previousTarget !== null && is_dir($previousTarget)) {
                        $this->switchCurrentLink($basePath, $previousTarget);
                    }

                    throw new RuntimeException('Post-activation health check failed; reverted current symlink.');
                }

                $activated = true;

                return ['exit_code' => 0, 'output' => "Activated release: {$releasePath}"];
            });

            // Execute post-activation steps (queue:restart) STRICTLY after current points to the new release
            foreach ($this->pipeline->buildPostActivationSteps($releasePath) as $step) {
                $recordStep($step->key, $step->name, $step->type, function () use ($step, $releasePath): array {
                    $result = $this->runner->run($step->command, $releasePath, $step->env, $step->timeout);

                    return ['exit_code' => $result->exitCode, 'output' => $result->combinedOutput()];
                });
            }

            $recordStep('prune_releases', 'Prune Old Releases Beyond Retention Limit', 'cleanup', function () use ($releasesDir, $releasePath): array {
                $pruned = $this->pruneOldReleases($releasesDir, $releasePath, $this->settings->keepReleases());

                return ['exit_code' => 0, 'output' => "Pruned {$pruned} expired release(s)."];
            });
        } catch (\Throwable $e) {
            if (! $activated && is_dir($releasePath)) {
                $this->deleteDirectory($releasePath);
            }

            throw $e;
        }
    }

    public function rollback(SystemGitDeployment $rollbackDeployment, SystemGitDeployment $targetDeployment, callable $recordStep): void
    {
        $basePath = rtrim($this->settings->basePath(), '/\\');
        $releasesDir = realpath($basePath.DIRECTORY_SEPARATOR.'releases');
        $targetPath = $targetDeployment->release_path !== null ? realpath($targetDeployment->release_path) : false;

        // Strict containment: must be a direct child release directory inside releases/
        if (
            $releasesDir === false
            || $targetPath === false
            || ! is_dir($targetPath)
            || ! str_starts_with($targetPath, $releasesDir.DIRECTORY_SEPARATOR)
            || dirname($targetPath) !== $releasesDir
        ) {
            throw new RuntimeException('Target release directory no longer exists inside releases/ for atomic rollback.');
        }

        $currentLink = $basePath.DIRECTORY_SEPARATOR.'current';
        $previousTarget = $this->resolveCurrentReleaseTarget($basePath, $currentLink);

        if ($previousTarget !== null && is_dir($previousTarget) && is_dir($previousTarget.DIRECTORY_SEPARATOR.'.git')) {
            try {
                $rollbackDeployment->forceFill(['from_commit' => $this->git->headCommit($previousTarget)->hash])->save();
            } catch (\Throwable) {
                // Ignore if previous target lacks git metadata
            }
        }

        $recordStep('rollback_symlink', 'Atomically Switch Current Symlink to Previous Release', 'activate', function () use ($basePath, $targetPath, $targetDeployment, $rollbackDeployment, $previousTarget): array {
            $this->switchCurrentLink($basePath, $targetPath);

            if (! $this->pipeline->healthCheck($targetPath)) {
                if ($previousTarget !== null && is_dir($previousTarget)) {
                    $this->switchCurrentLink($basePath, $previousTarget);
                }
                throw new RuntimeException('Rollback target failed health check; restored previous symlink.');
            }

            $rollbackDeployment->forceFill([
                'to_commit' => $targetDeployment->to_commit,
                'commit_message' => mb_substr('Atomic rollback to '.$targetDeployment->shortToCommit(), 0, 500),
                'commit_author' => $targetDeployment->commit_author,
                'release_path' => $targetPath,
            ])->save();

            return ['exit_code' => 0, 'output' => "Current symlink switched back to {$targetPath}"];
        });

        foreach ($this->pipeline->buildPostActivationSteps($targetPath) as $step) {
            $recordStep($step->key, $step->name, $step->type, function () use ($step, $targetPath): array {
                $result = $this->runner->run($step->command, $targetPath, $step->env, $step->timeout);

                return ['exit_code' => $result->exitCode, 'output' => $result->combinedOutput()];
            });
        }
    }

    private function switchCurrentLink(string $basePath, string $targetReleasePath): void
    {
        $currentLink = $basePath.DIRECTORY_SEPARATOR.'current';

        if (DIRECTORY_SEPARATOR === '\\') {
            if (is_link($currentLink)) {
                @rmdir($currentLink) || @unlink($currentLink);
            } elseif (is_file($currentLink)) {
                @unlink($currentLink);
            }

            if (! @symlink($targetReleasePath, $currentLink)) {
                $marker = $basePath.DIRECTORY_SEPARATOR.'current.release';
                if (file_put_contents($marker, $targetReleasePath."\n", LOCK_EX) === false) {
                    throw new RuntimeException("Unable to update release pointer at {$marker}.");
                }
            }

            return;
        }

        // POSIX atomic symlink switch via temp link + rename (zero-downtime)
        $tmpLink = $basePath.DIRECTORY_SEPARATOR.'.current-tmp-'.bin2hex(random_bytes(4));
        if (! symlink($targetReleasePath, $tmpLink)) {
            throw new RuntimeException("Failed to create temporary symlink {$tmpLink}.");
        }

        if (! rename($tmpLink, $currentLink)) {
            @unlink($tmpLink);
            throw new RuntimeException("Failed to atomically switch {$currentLink} symlink.");
        }
    }

    private function createLink(string $source, string $target, bool $isDirectory): void
    {
        if (@symlink($source, $target)) {
            return;
        }

        if (DIRECTORY_SEPARATOR === '\\' && ! $isDirectory && is_file($source)) {
            if (! copy($source, $target)) {
                throw new RuntimeException("Failed to link/copy shared file {$source} to {$target}.");
            }

            return;
        }

        if (DIRECTORY_SEPARATOR === '\\' && $isDirectory) {
            if (! is_dir($target)) {
                mkdir($target, 0755, true);
            }

            return;
        }

        throw new RuntimeException("Failed to create symlink from {$source} to {$target}.");
    }

    private function resolveCurrentReleaseTarget(string $basePath, string $currentLink): ?string
    {
        if (is_link($currentLink)) {
            $resolved = readlink($currentLink);
            if (! is_string($resolved)) {
                return null;
            }

            // Resolve relative symlinks against $basePath, not PHP's CWD
            if (! str_starts_with($resolved, '/') && preg_match('/^[A-Za-z]:/', $resolved) !== 1) {
                $resolved = $basePath.DIRECTORY_SEPARATOR.$resolved;
            }

            return realpath($resolved) ?: $resolved;
        }

        $marker = $basePath.DIRECTORY_SEPARATOR.'current.release';
        if (is_file($marker)) {
            $path = trim((string) file_get_contents($marker));

            return $path !== '' ? (realpath($path) ?: $path) : null;
        }

        return null;
    }

    private function pruneOldReleases(string $releasesDir, string $activeReleasePath, int $keep): int
    {
        $entries = scandir($releasesDir);
        if (! is_array($entries)) {
            return 0;
        }

        $dirs = [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $full = $releasesDir.DIRECTORY_SEPARATOR.$entry;
            if (is_dir($full) && ! is_link($full)) {
                $dirs[] = $full;
            }
        }

        // Newest release directories first (YmdHis-hex naming)
        rsort($dirs, SORT_STRING);

        $activeReal = realpath($activeReleasePath) ?: $activeReleasePath;

        $pruned = 0;
        foreach (array_slice($dirs, $keep) as $oldDir) {
            $oldReal = realpath($oldDir) ?: $oldDir;
            if ($oldReal === $activeReal) {
                continue;
            }

            $this->deleteDirectory($oldDir);
            $pruned++;
        }

        return $pruned;
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir) || is_link($dir)) {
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
            if (is_dir($path) && ! is_link($path)) {
                $this->deleteDirectory($path);
            } else {
                @chmod($path, 0666);
                @unlink($path);
            }
        }
        @chmod($dir, 0777);
        @rmdir($dir);
    }
}
