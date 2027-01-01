<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Illuminate\Support\Facades\Artisan;
use Modules\System\Contracts\GitDeploymentStrategy;
use Modules\System\Contracts\GitEngine;
use Modules\System\Contracts\ProcessRunner;
use Modules\System\Enums\GitDeployStrategy;
use Modules\System\Models\SystemGitDeployment;
use RuntimeException;

final class InPlaceGitStrategy implements GitDeploymentStrategy
{
    public function __construct(
        private readonly GitEngine $git,
        private readonly ProcessRunner $runner,
        private readonly LaravelPipelineAdapter $pipeline,
        private readonly GitSettings $settings,
    ) {}

    public function strategy(): GitDeployStrategy
    {
        return GitDeployStrategy::InPlace;
    }

    public function deploy(SystemGitDeployment $deployment, callable $recordStep): void
    {
        $workspace = $this->settings->basePath();
        $branch = $deployment->branch;
        $keyPath = $this->settings->sshPrivateKeyPath();
        $this->git->validateRef($branch);

        $fromCommit = '';
        $recordStep('preflight_clean', 'Verify Clean Git Working Tree & Branch', 'preflight', function () use ($workspace, $branch, $deployment, &$fromCommit): array {
            if (! $this->git->isWorkingTreeClean($workspace)) {
                throw new RuntimeException('Working tree has uncommitted changes. Commit or stash local edits before running an in-place Git update.');
            }

            $head = $this->git->headCommit($workspace);
            $fromCommit = $head->hash;
            $deployment->forceFill([
                'from_commit' => $fromCommit,
                'release_path' => $workspace,
            ])->save();

            // Ensure HEAD is attached to the configured branch (never detached)
            $this->git->checkoutBranch($workspace, $branch);

            return ['exit_code' => 0, 'output' => "Clean tree on {$branch} at {$head->shortHash} ({$head->message})"];
        });

        $recordStep('git_fetch', "Fetch Remote Updates ({$branch})", 'git', function () use ($workspace, $keyPath): array {
            $buffer = '';
            $this->git->fetch($workspace, $keyPath, static function (string $type, string $chunk) use (&$buffer): void {
                $buffer .= $chunk;
            });

            return ['exit_code' => 0, 'output' => trim($buffer) !== '' ? trim($buffer) : 'Remote refs fetched successfully.'];
        });

        $manageMaintenance = realpath($workspace) === realpath(base_path()) && ! app()->environment('testing');
        $enteredMaintenance = false;
        $advancedHead = false;
        $recoverySucceeded = true;

        try {
            if ($manageMaintenance) {
                Artisan::call('down', ['--retry' => 60]);
                $enteredMaintenance = true;
            }

            $recordStep('git_fast_forward', "Fast-Forward Merge origin/{$branch}", 'git', function () use ($workspace, $branch, $deployment, &$advancedHead): array {
                $buffer = '';
                $this->git->fastForward($workspace, $branch, static function (string $type, string $chunk) use (&$buffer): void {
                    $buffer .= $chunk;
                });

                $newHead = $this->git->headCommit($workspace);
                $advancedHead = $newHead->hash !== $deployment->from_commit;
                $deployment->forceFill([
                    'to_commit' => $newHead->hash,
                    'commit_message' => mb_substr($newHead->message, 0, 500),
                    'commit_author' => mb_substr($newHead->authorName, 0, 191),
                ])->save();

                return ['exit_code' => 0, 'output' => trim($buffer."\nNow at {$newHead->shortHash}: {$newHead->message}")];
            });

            foreach ($this->pipeline->buildPreActivationSteps($workspace) as $step) {
                $recordStep($step->key, $step->name, $step->type, function () use ($step, $workspace): array {
                    $result = $this->runner->run($step->command, $workspace, $step->env, $step->timeout);
                    if (! $result->isSuccessful() && ! $step->continueOnFailure) {
                        throw new RuntimeException("Pipeline step [{$step->name}] failed (exit {$result->exitCode}): ".$result->combinedOutput());
                    }

                    return ['exit_code' => $result->exitCode, 'output' => $result->combinedOutput()];
                });
            }

            $recordStep('health_check', 'Verify Application Boot Health', 'verify', function () use ($workspace): array {
                if (! $this->pipeline->healthCheck($workspace)) {
                    throw new RuntimeException('Post-deployment artisan boot health check failed.');
                }

                return ['exit_code' => 0, 'output' => 'Application health check passed.'];
            });

            foreach ($this->pipeline->buildPostActivationSteps($workspace) as $step) {
                $recordStep($step->key, $step->name, $step->type, function () use ($step, $workspace): array {
                    $result = $this->runner->run($step->command, $workspace, $step->env, $step->timeout);

                    return ['exit_code' => $result->exitCode, 'output' => $result->combinedOutput()];
                });
            }
        } catch (\Throwable $e) {
            if ($advancedHead && $fromCommit !== '') {
                try {
                    // Reset branch cleanly to previous commit (never detached HEAD)
                    $this->git->resetHard($workspace, $fromCommit);
                    foreach ($this->pipeline->buildRollbackRefreshSteps($workspace) as $refreshStep) {
                        $this->runner->run($refreshStep->command, $workspace, $refreshStep->env, $refreshStep->timeout);
                    }
                } catch (\Throwable) {
                    $recoverySucceeded = false;
                }
            }

            throw $e;
        } finally {
            if ($enteredMaintenance && $recoverySucceeded) {
                Artisan::call('up');
            }
        }
    }

    public function rollback(SystemGitDeployment $rollbackDeployment, SystemGitDeployment $targetDeployment, callable $recordStep): void
    {
        $workspace = $this->settings->basePath();
        $branch = $targetDeployment->branch;
        $targetCommit = trim((string) $targetDeployment->to_commit);

        if ($targetCommit === '') {
            throw new RuntimeException('Target deployment has no recorded commit hash to roll back to.');
        }

        $this->git->validateRef($branch);
        $this->git->validateRef($targetCommit);

        $recordStep('rollback_preflight', 'Verify Clean Working Tree for Rollback', 'preflight', function () use ($workspace, $branch, $rollbackDeployment): array {
            if (! $this->git->isWorkingTreeClean($workspace)) {
                throw new RuntimeException('Working tree is dirty; cannot safely roll back in-place.');
            }

            $current = $this->git->headCommit($workspace);
            $rollbackDeployment->forceFill([
                'from_commit' => $current->hash,
                'release_path' => $workspace,
            ])->save();

            $this->git->checkoutBranch($workspace, $branch);

            return ['exit_code' => 0, 'output' => "Rolling back branch {$branch} from {$current->shortHash}"];
        });

        $manageMaintenance = realpath($workspace) === realpath(base_path()) && ! app()->environment('testing');
        $enteredMaintenance = false;

        try {
            if ($manageMaintenance) {
                Artisan::call('down', ['--retry' => 60]);
                $enteredMaintenance = true;
            }

            $recordStep('rollback_reset', "Reset Branch [{$branch}] to Commit {$targetDeployment->shortToCommit()}", 'git', function () use ($workspace, $targetCommit, $rollbackDeployment): array {
                $this->git->resetHard($workspace, $targetCommit);
                $head = $this->git->headCommit($workspace);

                $rollbackDeployment->forceFill([
                    'to_commit' => $head->hash,
                    'commit_message' => mb_substr("Rollback to {$head->shortHash}: {$head->message}", 0, 500),
                    'commit_author' => mb_substr($head->authorName, 0, 191),
                ])->save();

                return ['exit_code' => 0, 'output' => "Reset branch cleanly to {$head->shortHash}: {$head->message}"];
            });

            foreach ($this->pipeline->buildRollbackRefreshSteps($workspace) as $step) {
                $recordStep($step->key, $step->name, $step->type, function () use ($step, $workspace): array {
                    $result = $this->runner->run($step->command, $workspace, $step->env, $step->timeout);

                    return ['exit_code' => $result->exitCode, 'output' => $result->combinedOutput()];
                });
            }

            $recordStep('rollback_health', 'Verify Post-Rollback Health', 'verify', function () use ($workspace): array {
                if (! $this->pipeline->healthCheck($workspace)) {
                    throw new RuntimeException('Post-rollback health check failed.');
                }

                return ['exit_code' => 0, 'output' => 'Rollback health check passed.'];
            });
        } finally {
            if ($enteredMaintenance) {
                Artisan::call('up');
            }
        }
    }
}
