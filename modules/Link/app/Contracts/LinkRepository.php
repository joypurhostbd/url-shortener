<?php

declare(strict_types=1);

namespace Modules\Link\Contracts;

use Modules\Link\Data\LinkData;

interface LinkRepository
{
    public function findByDomainAndSlug(int $domainId, string $slug): ?LinkData;

    public function findByPublicId(string $publicId): ?LinkData;

    public function slugExists(int $domainId, string $slug, ?int $ignoreLinkId = null): bool;

    /**
     * @return list<LinkData>
     */
    public function recentForAnonymousToken(string $tokenHash, int $limit = 10): array;

    public function incrementClicks(int $linkId): void;

    public function invalidateCache(int $domainId, string $slug): void;
}
