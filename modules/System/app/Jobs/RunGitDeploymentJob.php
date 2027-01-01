<?php

declare(strict_types=1);

namespace Modules\System\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Models\SystemGitDeployment;
use Modules\System\Services\GitDeploymentOrchestrator;
use Throwable;

final class RunGitDeploymentJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 1200;

    public function __construct(
        public readonly int $deploymentId,
        public readonly ?int $rollbackTargetDeploymentId = null,
    ) {}

    public function handle(GitDeploymentOrchestrator $orchestrator): void
    {
        $deployment = SystemGitDeployment::query()->find($this->deploymentId);
        if ($deployment === null) {
            return;
        }

        if ($this->rollbackTargetDeploymentId !== null) {
            $target = SystemGitDeployment::query()->find($this->rollbackTargetDeploymentId);
            if ($target === null) {
                $deployment->forceFill([
                    'status' => DeploymentStatus::Failed,
                    'failure_message' => 'Target deployment record for rollback no longer exists.',
                    'completed_at' => now(),
                ])->save();

                return;
            }

            $orchestrator->runRollback($deployment, $target);

            return;
        }

        $orchestrator->runDeployment($deployment);
    }

    public function failed(?Throwable $exception): void
    {
        $deployment = SystemGitDeployment::query()->find($this->deploymentId);
        if ($deployment !== null && ! $deployment->status->isTerminal()) {
            $deployment->forceFill([
                'status' => DeploymentStatus::Failed,
                'failure_message' => mb_strcut($exception?->getMessage() ?? 'Deployment worker terminated unexpectedly.', 0, 60000, 'UTF-8'),
                'completed_at' => now(),
            ])->save();
        }

        if (app()->isDownForMaintenance()) {
            Artisan::call('up');
        }
    }
}
