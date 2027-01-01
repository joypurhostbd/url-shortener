<?php

declare(strict_types=1);

namespace Modules\System\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Enums\DeploymentTrigger;
use Modules\System\Jobs\RunGitDeploymentJob;
use Modules\System\Models\SystemGitDeployment;
use Modules\System\Services\GitDeploymentOrchestrator;
use Modules\System\Services\GitSettings;
use RuntimeException;

final class RollbackGitDeploymentAction
{
    public function __construct(
        private readonly GitSettings $settings,
        private readonly GitDeploymentOrchestrator $orchestrator,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function execute(
        ?User $actor,
        SystemGitDeployment $targetDeployment,
        bool $sync = false,
        bool $fromCli = false,
    ): SystemGitDeployment {
        if ($fromCli) {
            if (! app()->runningInConsole()) {
                throw new AuthorizationException('CLI rollback can only be executed from console.');
            }
        } elseif (! $actor instanceof User || ! $actor->hasRole(RoleName::SuperAdmin->value)) {
            throw new AuthorizationException('Only Super Admins may trigger Git rollbacks.');
        }

        if (! $this->settings->isEnabled()) {
            throw new RuntimeException('Git deployments are disabled.');
        }

        $inFlight = SystemGitDeployment::query()
            ->whereIn('status', [
                DeploymentStatus::Pending->value,
                DeploymentStatus::Queued->value,
                DeploymentStatus::Preparing->value,
                DeploymentStatus::Running->value,
                DeploymentStatus::Activating->value,
            ])
            ->exists();

        if ($inFlight) {
            throw new RuntimeException('Another Git deployment or rollback is already in progress.');
        }

        if ($targetDeployment->status !== DeploymentStatus::Active) {
            throw new RuntimeException('Can only roll back to a previously successful active deployment.');
        }

        $rollback = SystemGitDeployment::query()->create([
            'triggered_by_user_id' => $actor?->id,
            'trigger_type' => DeploymentTrigger::Rollback,
            'strategy' => $targetDeployment->strategy,
            'branch' => $targetDeployment->branch,
            'status' => DeploymentStatus::Queued,
        ]);

        if ($sync) {
            return $this->orchestrator->runRollback($rollback, $targetDeployment);
        }

        RunGitDeploymentJob::dispatch($rollback->id, $targetDeployment->id);

        return $rollback;
    }
}
