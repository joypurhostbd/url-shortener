<?php

declare(strict_types=1);

namespace Modules\Splash\Contracts;

use Modules\Splash\Data\SplashPageData;

interface SplashResolver
{
    public function resolveById(int $id): ?SplashPageData;

    /**
     * @return list<SplashPageData>
     */
    public function availableForUser(int $userId, ?int $workspaceId = null): array;
}
