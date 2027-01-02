<?php

declare(strict_types=1);

namespace Modules\Link\Repositories;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Link\Contracts\LinkRepository;
use Modules\Link\Data\LinkData;
use Modules\Link\Models\Link;

final class CachedEloquentLinkRepository implements LinkRepository
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly string $cachePrefix,
        private readonly int $cacheTtlSeconds,
    ) {}

    public function findByDomainAndSlug(int $domainId, string $slug): ?LinkData
    {
        $trimmedSlug = trim($slug);

        if ($trimmedSlug === '') {
            return null;
        }

        /** @var array<string, mixed>|false $cached */
        $cached = $this->cache->remember(
            $this->cacheKey($domainId, $trimmedSlug),
            $this->cacheTtlSeconds,
            static function () use ($domainId, $trimmedSlug): array|false {
                $link = Link::query()
                    ->with('targetingRules')
                    ->where('domain_id', $domainId)
                    ->where('slug', $trimmedSlug)
                    ->first();

                return $link instanceof Link ? $link->toData()->toArray() : false;
            },
        );

        return is_array($cached) ? LinkData::fromArray($cached) : null;
    }

    public function findByPublicId(string $publicId): ?LinkData
    {
        $link = Link::query()
            ->with('targetingRules')
            ->where('public_id', $publicId)
            ->first();

        return $link instanceof Link ? $link->toData() : null;
    }

    /**
     * @param  list<int>  $ids
     * @return list<LinkData>
     */
    public function findManyByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $links = Link::query()
            ->with('targetingRules')
            ->whereIn('id', $ids)
            ->get();

        return $this->hydrateCollection($links);
    }

    /**
     * @return list<LinkData>
     */
    public function forUserOrWorkspace(int $userId, ?int $workspaceId = null, int $limit = 100): array
    {
        $links = Link::query()
            ->with('targetingRules')
            ->where(static function ($query) use ($userId, $workspaceId): void {
                $query->where('user_id', $userId);
                if ($workspaceId !== null) {
                    $query->orWhere('workspace_id', $workspaceId);
                }
            })
            ->latest('id')
            ->limit($limit)
            ->get();

        return $this->hydrateCollection($links);
    }

    public function slugExists(int $domainId, string $slug, ?int $ignoreLinkId = null): bool
    {
        return Link::withTrashed()
            ->where('domain_id', $domainId)
            ->where('slug', trim($slug))
            ->when($ignoreLinkId !== null, static fn ($query) => $query->whereKeyNot($ignoreLinkId))
            ->exists();
    }

    /**
     * @return list<LinkData>
     */
    public function recentForAnonymousToken(string $tokenHash, int $limit = 10): array
    {
        if ($tokenHash === '') {
            return [];
        }

        $links = Link::query()
            ->with('targetingRules')
            ->whereNull('user_id')
            ->where('anonymous_token', $tokenHash)
            ->latest('id')
            ->limit($limit)
            ->get();

        return $this->hydrateCollection($links);
    }

    public function incrementClicks(int $linkId): void
    {
        $link = Link::query()->select(['id', 'domain_id', 'slug', 'max_clicks'])->find($linkId);

        if (! $link instanceof Link) {
            return;
        }

        Link::query()
            ->whereKey($linkId)
            ->increment('clicks_count', 1, ['last_clicked_at' => now()]);

        if ($link->max_clicks !== null) {
            $this->invalidateCache($link->domain_id, $link->slug);
        }
    }

    public function invalidateCache(int $domainId, string $slug): void
    {
        $this->cache->forget($this->cacheKey($domainId, trim($slug)));
    }

    /**
     * Batch-hydrate Link models into LinkData DTOs without N+1 queries on link_pixels.
     *
     * @param  Collection<int, Link>  $links
     * @return list<LinkData>
     */
    private function hydrateCollection(Collection $links): array
    {
        if ($links->isEmpty()) {
            return [];
        }

        $linkIds = $links->pluck('id')->all();

        /** @var array<int, list<int>> $pixelsByLink */
        $pixelsByLink = [];
        $rows = DB::table('link_pixels')
            ->whereIn('link_id', $linkIds)
            ->get(['link_id', 'pixel_id']);

        foreach ($rows as $row) {
            $lid = (int) $row->link_id;
            $pixelsByLink[$lid][] = (int) $row->pixel_id;
        }

        return array_values(
            $links->map(static fn (Link $link): LinkData => $link->toData($pixelsByLink[$link->id] ?? []))->all(),
        );
    }

    private function cacheKey(int $domainId, string $slug): string
    {
        return $this->cachePrefix.$domainId.':'.$slug;
    }
}
