<?php

declare(strict_types=1);

namespace Modules\Splash\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanFeature;
use Modules\Billing\Enums\PlanQuota;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Modules\Moderation\Contracts\UrlSafetyChecker;
use Modules\Splash\Enums\OverlayType;
use Modules\Splash\Enums\SplashKind;
use Modules\Splash\Models\SplashPage;

final class CreateSplashPageAction
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly UrlSafetyChecker $urlSafety,
        private readonly EntitlementChecker $entitlements,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public function execute(
        User $user,
        string $name,
        SplashKind $kind,
        string $headline,
        ?string $message = null,
        ?OverlayType $overlayType = null,
        ?string $ctaLabel = null,
        ?string $ctaUrl = null,
        int $countdownSeconds = 5,
        string $brandColor = '#4F46E5',
        array $config = [],
        ?int $workspaceId = null,
    ): SplashPage {
        if (! $this->features->enabled(Feature::SplashPages)) {
            throw ValidationException::withMessages(['name' => 'Splash and Overlay pages are disabled by the administrator.']);
        }

        $this->entitlements->assertFeatureEnabled($user->id, $workspaceId, PlanFeature::SplashPages);
        $this->entitlements->assertWithinQuota(
            $user->id,
            $workspaceId,
            PlanQuota::SplashPages,
            SplashPage::query()->where('user_id', $user->id)->count(),
        );

        $cleanCtaUrl = trim((string) $ctaUrl);

        if ($cleanCtaUrl !== '') {
            $safety = $this->urlSafety->check($cleanCtaUrl);
            if (! $safety->allowed) {
                throw ValidationException::withMessages([
                    'cta_url' => $safety->reason ?? 'CTA URL is not allowed.',
                ]);
            }
        }

        $cleanColor = preg_match('/^#[0-9A-Fa-f]{6}$/', trim($brandColor)) === 1
            ? strtoupper(trim($brandColor))
            : '#4F46E5';

        return SplashPage::query()->create([
            'user_id' => $user->id,
            'workspace_id' => $workspaceId,
            'name' => trim($name),
            'kind' => $kind,
            'overlay_type' => $kind === SplashKind::Overlay ? ($overlayType ?? OverlayType::Message) : null,
            'headline' => trim($headline),
            'message' => $message !== null && trim($message) !== '' ? trim($message) : null,
            'cta_label' => $ctaLabel !== null && trim($ctaLabel) !== '' ? trim($ctaLabel) : null,
            'cta_url' => $cleanCtaUrl !== '' ? $cleanCtaUrl : null,
            'countdown_seconds' => max(0, min(60, $countdownSeconds)),
            'brand_color' => $cleanColor,
            'config' => $config,
            'is_active' => true,
        ]);
    }
}
