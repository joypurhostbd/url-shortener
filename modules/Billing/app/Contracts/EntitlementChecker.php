<?php

declare(strict_types=1);

namespace Modules\Billing\Contracts;

use Modules\Billing\Data\PlanData;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;

interface EntitlementChecker
{
    public function activePlanFor(int $userId, ?int $workspaceId = null): ?PlanData;

    public function hasFeature(int $userId, ?int $workspaceId, PlanFeature $feature): bool;

    public function quotaLimit(int $userId, ?int $workspaceId, PlanQuota $quota): ?int;

    /**
     * Throw ValidationException if creating another resource exceeds the active plan limit.
     */
    public function assertWithinQuota(int $userId, ?int $workspaceId, PlanQuota $quota, int $currentUsage): void;

    /**
     * Throw ValidationException if the active plan does not include the requested feature.
     */
    public function assertFeatureEnabled(int $userId, ?int $workspaceId, PlanFeature $feature): void;
}
