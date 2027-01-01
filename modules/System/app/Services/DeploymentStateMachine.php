<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Modules\System\Enums\DeploymentStatus;
use Modules\System\Models\SystemGitDeployment;
use RuntimeException;

final class DeploymentStateMachine
{
    /**
     * @var array<string, list<DeploymentStatus>>
     */
    private const ALLOWED_TRANSITIONS = [
        DeploymentStatus::Pending->value => [
            DeploymentStatus::Queued,
            DeploymentStatus::Cancelled,
        ],
        DeploymentStatus::Queued->value => [
            DeploymentStatus::Preparing,
            DeploymentStatus::Failed,
            DeploymentStatus::Cancelled,
        ],
        DeploymentStatus::Preparing->value => [
            DeploymentStatus::Running,
            DeploymentStatus::Failed,
            DeploymentStatus::Cancelled,
        ],
        DeploymentStatus::Running->value => [
            DeploymentStatus::Activating,
            DeploymentStatus::Failed,
            DeploymentStatus::Cancelled,
        ],
        DeploymentStatus::Activating->value => [
            DeploymentStatus::Active,
            DeploymentStatus::RolledBack,
            DeploymentStatus::Failed,
        ],
        DeploymentStatus::Active->value => [
            DeploymentStatus::RolledBack,
        ],
        DeploymentStatus::Failed->value => [],
        DeploymentStatus::RolledBack->value => [],
        DeploymentStatus::Cancelled->value => [],
    ];

    public function canTransition(DeploymentStatus $from, DeploymentStatus $to): bool
    {
        return in_array($to, self::ALLOWED_TRANSITIONS[$from->value], true);
    }

    public function transition(SystemGitDeployment $deployment, DeploymentStatus $next): void
    {
        $current = $deployment->status;

        if (! $this->canTransition($current, $next)) {
            throw new RuntimeException("Invalid deployment state transition from [{$current->value}] to [{$next->value}].");
        }

        $deployment->status = $next;

        if (in_array($next, [DeploymentStatus::Preparing, DeploymentStatus::Running], true) && $deployment->started_at === null) {
            $deployment->started_at = now();
        }

        if ($next->isTerminal() && $deployment->completed_at === null) {
            $deployment->completed_at = now();
            if ($deployment->started_at !== null) {
                $deployment->duration_seconds = max(0, (int) $deployment->started_at->diffInSeconds($deployment->completed_at));
            }
        }

        $deployment->save();
    }
}
