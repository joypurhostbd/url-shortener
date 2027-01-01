<?php

declare(strict_types=1);

namespace Modules\Billing\Services;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Data\PlanData;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;

final class PlanEntitlementChecker implements EntitlementChecker
{
    public function __construct(
        private readonly FeatureManager $features,
    ) {}

    public function activePlanFor(int $userId, ?int $workspaceId = null): ?PlanData
    {
        $entitledStatuses = [SubscriptionStatus::Active->value, SubscriptionStatus::Trialing->value];

        $subscription = Subscription::query()
            ->with('plan')
            ->whereIn('status', $entitledStatuses)
            ->where(static function ($query) use ($userId, $workspaceId): void {
                $query->where('user_id', $userId);
                if ($workspaceId !== null) {
                    $query->orWhere('workspace_id', $workspaceId);
                }
            })
            ->where(static function ($query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->latest('id')
            ->first();

        if ($subscription instanceof Subscription) {
            return $subscription->plan->toData();
        }

        $defaultPlan = Plan::query()
            ->where('is_default', true)
            ->where('is_active', true)
            ->first();

        return $defaultPlan instanceof Plan ? $defaultPlan->toData() : null;
    }

    public function hasFeature(int $userId, ?int $workspaceId, PlanFeature $feature): bool
    {
        if ($this->isBypassed($userId)) {
            return true;
        }

        $plan = $this->activePlanFor($userId, $workspaceId);

        if ($plan === null) {
            return true;
        }

        return $plan->allowsFeature($feature);
    }

    public function quotaLimit(int $userId, ?int $workspaceId, PlanQuota $quota): ?int
    {
        if ($this->isBypassed($userId)) {
            return null;
        }

        $plan = $this->activePlanFor($userId, $workspaceId);

        if ($plan === null) {
            return null;
        }

        return $plan->quotaLimit($quota);
    }

    public function assertWithinQuota(int $userId, ?int $workspaceId, PlanQuota $quota, int $currentUsage): void
    {
        $limit = $this->quotaLimit($userId, $workspaceId, $quota);

        if ($limit !== null && $currentUsage >= $limit) {
            throw ValidationException::withMessages([
                'plan' => "You have reached your plan limit of {$limit} {$quota->label()}. Upgrade your plan on the Billing page to continue.",
            ]);
        }
    }

    public function assertFeatureEnabled(int $userId, ?int $workspaceId, PlanFeature $feature): void
    {
        if (! $this->hasFeature($userId, $workspaceId, $feature)) {
            throw ValidationException::withMessages([
                'plan' => "{$feature->label()} is not included in your current plan. Upgrade your plan on the Billing page to unlock it.",
            ]);
        }
    }

    private function isBypassed(int $userId): bool
    {
        if (! $this->features->enabled(Feature::SaasBilling)) {
            return true;
        }

        $user = User::query()->find($userId);

        return $user instanceof User && $user->hasAnyRole(RoleName::adminPanelRoles());
    }
}
