<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Illuminate\Support\Facades\Cache;
use Modules\System\Contracts\GitDeploymentStrategy;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Enums\GitDeployStrategy;
use Modules\System\Enums\StepStatus;
use Modules\System\Models\SystemGitDeployment;
use Modules\System\Models\SystemGitDeploymentStep;
use RuntimeException;

final class GitDeploymentOrchestrator
{
    public const LOCK_KEY = 'system:update:lock';

    public const LOCK_TTL_SECONDS = 1320;

    private const MAX_TEXT_BYTES = 60000;

    public function __construct(
        private readonly DeploymentStateMachine $stateMachine,
        private readonly InPlaceGitStrategy $inPlaceStrategy,
        private readonly AtomicSymlinkStrategy $atomicSymlinkStrategy,
        private readonly GitSettings $settings,
    ) {}

    public function runDeployment(SystemGitDeployment $deployment): SystemGitDeployment
    {
        // Shared lock with ApplySignedUpdateAction prevents concurrent ZIP & Git updates
        $lock = Cache::lock(self::LOCK_KEY, self::LOCK_TTL_SECONDS);
        if (! $lock->get()) {
            $deployment->forceFill([
                'failure_message' => 'Another system update or deployment is already in progress.',
            ])->save();
            $this->failSafely($deployment);

            throw new RuntimeException('Another system update or deployment is already in progress.');
        }

        $stepCounter = 0;

        try {
            $this->stateMachine->transition($deployment, DeploymentStatus::Preparing);
            $this->stateMachine->transition($deployment, DeploymentStatus::Running);

            $strategy = $this->resolveStrategy($deployment->strategy);
            $strategy->deploy($deployment, $this->buildStepRecorder($deployment, $stepCounter));

            $this->stateMachine->transition($deployment, DeploymentStatus::Activating);
            $this->stateMachine->transition($deployment, DeploymentStatus::Active);

            return $deployment->refresh();
        } catch (\Throwable $e) {
            $deployment->forceFill([
                'failure_message' => $this->sanitizeAndTruncate($e->getMessage()),
            ])->save();
            $this->failSafely($deployment);

            throw $e;
        } finally {
            $lock->release();
        }
    }

    public function runRollback(SystemGitDeployment $rollbackDeployment, SystemGitDeployment $targetDeployment): SystemGitDeployment
    {
        $lock = Cache::lock(self::LOCK_KEY, self::LOCK_TTL_SECONDS);
        if (! $lock->get()) {
            $rollbackDeployment->forceFill([
                'failure_message' => 'Another system update or deployment is already in progress.',
            ])->save();
            $this->failSafely($rollbackDeployment);

            throw new RuntimeException('Another system update or deployment is already in progress.');
        }

        $stepCounter = 0;

        try {
            $this->stateMachine->transition($rollbackDeployment, DeploymentStatus::Preparing);
            $this->stateMachine->transition($rollbackDeployment, DeploymentStatus::Running);

            $strategy = $this->resolveStrategy($rollbackDeployment->strategy);
            $strategy->rollback($rollbackDeployment, $targetDeployment, $this->buildStepRecorder($rollbackDeployment, $stepCounter));

            $this->stateMachine->transition($rollbackDeployment, DeploymentStatus::Activating);
            $this->stateMachine->transition($rollbackDeployment, DeploymentStatus::Active);

            return $rollbackDeployment->refresh();
        } catch (\Throwable $e) {
            $rollbackDeployment->forceFill([
                'failure_message' => $this->sanitizeAndTruncate($e->getMessage()),
            ])->save();
            $this->failSafely($rollbackDeployment);

            throw $e;
        } finally {
            $lock->release();
        }
    }

    private function resolveStrategy(GitDeployStrategy $strategy): GitDeploymentStrategy
    {
        return match ($strategy) {
            GitDeployStrategy::InPlace => $this->inPlaceStrategy,
            GitDeployStrategy::AtomicSymlink => $this->atomicSymlinkStrategy,
        };
    }

    /**
     * @return callable(string, string, string, callable(): array{exit_code: int, output: string}): void
     */
    private function buildStepRecorder(SystemGitDeployment $deployment, int &$stepCounter): callable
    {
        return function (string $key, string $name, string $type, callable $callback) use ($deployment, &$stepCounter): void {
            $stepCounter++;
            $start = microtime(true);

            /** @var SystemGitDeploymentStep $step */
            $step = $deployment->steps()->create([
                'step_order' => $stepCounter,
                'step_key' => $key,
                'step_name' => $name,
                'step_type' => $type,
                'status' => StepStatus::Running,
                'started_at' => now(),
            ]);

            try {
                /** @var array{exit_code: int, output: string} $outcome */
                $outcome = $callback();
                $durationMs = (int) round((microtime(true) - $start) * 1000);

                $step->forceFill([
                    'status' => $outcome['exit_code'] === 0 ? StepStatus::Succeeded : StepStatus::Failed,
                    'exit_code' => $outcome['exit_code'],
                    'output_log' => $this->sanitizeAndTruncate($outcome['output']),
                    'duration_ms' => $durationMs,
                    'completed_at' => now(),
                ])->save();
            } catch (\Throwable $e) {
                $durationMs = (int) round((microtime(true) - $start) * 1000);
                $step->forceFill([
                    'status' => StepStatus::Failed,
                    'exit_code' => 1,
                    'output_log' => $this->sanitizeAndTruncate($e->getMessage()),
                    'duration_ms' => $durationMs,
                    'completed_at' => now(),
                ])->save();

                throw $e;
            }
        };
    }

    private function sanitizeAndTruncate(string $raw): string
    {
        // Mask URL credentials (https://user:token@host) and Bearer tokens
        $redacted = (string) preg_replace('#(https?://)([^/@\s:]+):([^/@\s]+)@#i', '$1***:***@', $raw);
        $redacted = (string) preg_replace('/(Bearer\s+)[A-Za-z0-9._\-~+\/=]+/i', '$1[REDACTED]', $redacted);

        // Mask known application & webhook secrets if ever echoed by subprocesses
        foreach ([
            (string) config('app.key', ''),
            (string) config('database.connections.mariadb.password', ''),
            (string) config('database.connections.mysql.password', ''),
            (string) config('database.redis.default.password', ''),
            $this->settings->webhookSecret(),
        ] as $secret) {
            if (strlen($secret) >= 6) {
                $redacted = str_replace($secret, '[REDACTED]', $redacted);
            }
        }

        // Byte-safe UTF-8 truncation so MariaDB strict TEXT (65,535 bytes) never raises SQLSTATE[22001]
        return mb_strcut($redacted, 0, self::MAX_TEXT_BYTES, 'UTF-8');
    }

    private function failSafely(SystemGitDeployment $deployment): void
    {
        if ($this->stateMachine->canTransition($deployment->status, DeploymentStatus::Failed)) {
            $this->stateMachine->transition($deployment, DeploymentStatus::Failed);

            return;
        }

        if (! $deployment->status->isTerminal()) {
            $deployment->forceFill([
                'status' => DeploymentStatus::Failed,
                'completed_at' => now(),
            ])->save();
        }
    }
}
