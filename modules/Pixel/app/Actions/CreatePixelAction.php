<?php

declare(strict_types=1);

namespace Modules\Pixel\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Pixel\Enums\PixelProvider;
use Modules\Pixel\Models\Pixel;

final class CreatePixelAction
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly EntitlementChecker $entitlements,
    ) {}

    public function execute(
        User $user,
        string $name,
        PixelProvider $provider,
        string $pixelId,
        ?int $workspaceId = null,
    ): Pixel {
        if (! $this->features->enabled(Feature::Pixels)) {
            throw ValidationException::withMessages(['pixel_id' => 'Tracking pixels are disabled by the administrator.']);
        }

        $this->entitlements->assertFeatureEnabled($user->id, $workspaceId, PlanFeature::Pixels);
        $this->entitlements->assertWithinQuota(
            $user->id,
            $workspaceId,
            PlanQuota::Pixels,
            Pixel::query()->where('user_id', $user->id)->count(),
        );

        $trimmedId = trim($pixelId);

        if (! $provider->isValidPixelId($trimmedId)) {
            throw ValidationException::withMessages([
                'pixel_id' => "Invalid Pixel ID format for {$provider->label()}.",
            ]);
        }

        return Pixel::query()->create([
            'user_id' => $user->id,
            'workspace_id' => $workspaceId,
            'name' => trim($name),
            'provider' => $provider,
            'pixel_id' => $trimmedId,
            'is_active' => true,
        ]);
    }
}
