<?php

declare(strict_types=1);

namespace Modules\Campaign\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Campaign\Enums\RotatorMode;
use Modules\Campaign\Models\Campaign;

final class CreateCampaignAction
{
    public function __construct(
        private readonly EntitlementChecker $entitlements,
    ) {}

    public function execute(
        User $user,
        string $name,
        string $slug,
        ?string $description = null,
        bool $isPublic = true,
        bool $rotatorEnabled = true,
        RotatorMode $rotatorMode = RotatorMode::Sequential,
        ?int $workspaceId = null,
    ): Campaign {
        $this->entitlements->assertFeatureEnabled($user->id, $workspaceId, PlanFeature::Campaigns);
        $this->entitlements->assertWithinQuota(
            $user->id,
            $workspaceId,
            PlanQuota::Campaigns,
            Campaign::query()->where('user_id', $user->id)->count(),
        );

        $normalized = strtolower(trim($slug));

        if (preg_match('/^[a-z0-9][a-z0-9_-]{1,98}[a-z0-9]$/', $normalized) !== 1) {
            throw ValidationException::withMessages([
                'slug' => 'Campaign slug must be 3–100 lowercase letters, numbers, hyphens, or underscores.',
            ]);
        }

        if (Campaign::withTrashed()->where('slug', $normalized)->exists()) {
            throw ValidationException::withMessages(['slug' => 'This campaign slug is already taken.']);
        }

        return Campaign::query()->create([
            'user_id' => $user->id,
            'workspace_id' => $workspaceId,
            'name' => trim($name),
            'slug' => $normalized,
            'description' => $description !== null && trim($description) !== '' ? trim($description) : null,
            'is_public' => $isPublic,
            'rotator_enabled' => $rotatorEnabled,
            'rotator_mode' => $rotatorMode,
        ]);
    }
}
