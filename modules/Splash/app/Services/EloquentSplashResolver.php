<?php

declare(strict_types=1);

namespace Modules\Splash\Services;

use Modules\Splash\Contracts\SplashResolver;
use Modules\Splash\Data\SplashPageData;
use Modules\Splash\Models\SplashPage;

final class EloquentSplashResolver implements SplashResolver
{
    public function resolveById(int $id): ?SplashPageData
    {
        $page = SplashPage::query()
            ->whereKey($id)
            ->where('is_active', true)
            ->first();

        return $page instanceof SplashPage ? $page->toData() : null;
    }

    /**
     * @return list<SplashPageData>
     */
    public function availableForUser(int $userId, ?int $workspaceId = null): array
    {
        return array_values(
            SplashPage::query()
                ->where('is_active', true)
                ->where(static function ($query) use ($userId, $workspaceId): void {
                    $query->where('user_id', $userId);
                    if ($workspaceId !== null) {
                        $query->orWhere('workspace_id', $workspaceId);
                    }
                })
                ->orderBy('name')
                ->get()
                ->map(static fn (SplashPage $page): SplashPageData => $page->toData())
                ->all(),
        );
    }
}
