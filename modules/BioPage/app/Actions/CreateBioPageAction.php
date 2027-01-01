<?php

declare(strict_types=1);

namespace Modules\BioPage\Actions;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanQuota;
use Modules\BioPage\Data\BioThemeData;
use Modules\BioPage\Models\BioPage;

final class CreateBioPageAction
{
    public function __construct(
        private readonly EntitlementChecker $entitlements,
    ) {}

    public function execute(
        User $user,
        string $slug,
        string $title,
        ?string $bio = null,
        ?BioThemeData $theme = null,
    ): BioPage {
        $this->entitlements->assertWithinQuota(
            $user->id,
            null,
            PlanQuota::BioPages,
            BioPage::query()->where('user_id', $user->id)->count(),
        );

        $normalizedSlug = strtolower(trim($slug));

        if (preg_match('/^[a-z0-9][a-z0-9_-]{1,98}[a-z0-9]$/', $normalizedSlug) !== 1) {
            throw ValidationException::withMessages([
                'slug' => 'Bio handle must be 3–100 lowercase letters, numbers, hyphens, or underscores.',
            ]);
        }

        if (BioPage::withTrashed()->where('slug', $normalizedSlug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => 'This Bio handle is already taken.',
            ]);
        }

        return BioPage::query()->create([
            'user_id' => $user->id,
            'slug' => $normalizedSlug,
            'title' => trim($title),
            'bio' => $bio !== null && trim($bio) !== '' ? trim($bio) : null,
            'theme' => ($theme ?? BioThemeData::forPreset('midnight'))->toArray(),
            'is_published' => true,
        ]);
    }
}
