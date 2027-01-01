<?php

declare(strict_types=1);

namespace Modules\System\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\System\Contracts\GitEngine;
use Modules\System\Enums\DeploymentStatus;
use Modules\System\Enums\DeploymentTrigger;
use Modules\System\Jobs\RunGitDeploymentJob;
use Modules\System\Models\SystemGitDeployment;
use Modules\System\Services\GitDeploymentOrchestrator;
use Modules\System\Services\GitSettings;
use RuntimeException;

final class TriggerGitDeploymentAction
{
    public function __construct(
        private readonly GitSettings $settings,
        private readonly GitEngine $git,
        private readonly GitDeploymentOrchestrator $orchestrator,
    ) {}

    /**
     * @throws AuthorizationException
     * @throws RuntimeException
     */
    public function execute(
        ?User $actor,
        DeploymentTrigger $trigger,
        ?string $branch = null,
        bool $sync = false,
    ): SystemGitDeployment {
        if ($trigger === DeploymentTrigger::Manual) {
            if (! $actor instanceof User || ! $actor->hasRole(RoleName::SuperAdmin->value)) {
                throw new AuthorizationException('Only Super Admins may trigger Git deployments.');
            }
        } elseif ($trigger === DeploymentTrigger::Cli && ! app()->runningInConsole()) {
            throw new AuthorizationException('CLI Git deployment trigger can only be invoked from console.');
        }

        if (! $this->settings->isEnabled()) {
            throw new RuntimeException('Git deployments are disabled. Enable them in System → Git Deployments first.');
        }

        if ($this->hasInFlightDeployment()) {
            throw new RuntimeException('Another Git deployment is already queued or running. Wait for it to finish.');
        }

        $targetBranch = $branch !== null && trim($branch) !== '' ? trim($branch) : $this->settings->branch();
        $this->git->validateRef($targetBranch);

        $deployment = SystemGitDeployment::query()->create([
            'triggered_by_user_id' => $actor?->id,
            'trigger_type' => $trigger,
            'strategy' => $this->settings->strategy(),
            'branch' => $targetBranch,
            'status' => DeploymentStatus::Queued,
        ]);

        if ($sync) {
            return $this->orchestrator->runDeployment($deployment);
        }

        RunGitDeploymentJob::dispatch($deployment->id);

        return $deployment;
    }

    private function hasInFlightDeployment(): bool
    {
        return SystemGitDeployment::query()
            ->whereIn('status', [
                DeploymentStatus::Pending->value,
                DeploymentStatus::Queued->value,
                DeploymentStatus::Preparing->value,
                DeploymentStatus::Running->value,
                DeploymentStatus::Activating->value,
            ])
            ->exists();
    }
}
