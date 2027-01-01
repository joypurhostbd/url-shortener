<?php

declare(strict_types=1);

namespace Modules\Domain\Repositories;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Data\DomainData;
use Modules\Domain\Enums\DomainStatus;
use Modules\Domain\Models\Domain;

final class CachedEloquentDomainResolver implements DomainResolver
{
    public function __construct(
        private readonly CacheRepository $cache,
        private readonly string $cachePrefix,
        private readonly int $cacheTtlSeconds,
    ) {}

    public function resolveByHost(string $host): ?DomainData
    {
        $normalized = Domain::normalizeHost($host);

        if ($normalized === '') {
            return null;
        }

        /** @var array<string, mixed>|false $cached */
        $cached = $this->cache->remember(
            $this->hostKey($normalized),
            $this->cacheTtlSeconds,
            static function () use ($normalized): array|false {
                $domain = Domain::query()
                    ->where('host', $normalized)
                    ->where('status', DomainStatus::Active->value)
                    ->first();

                return $domain instanceof Domain ? $domain->toData()->toArray() : false;
            },
        );

        return is_array($cached) ? DomainData::fromArray($cached) : null;
    }

    public function resolveById(int $id): ?DomainData
    {
        /** @var array<string, mixed>|false $cached */
        $cached = $this->cache->remember(
            $this->idKey($id),
            $this->cacheTtlSeconds,
            static function () use ($id): array|false {
                $domain = Domain::query()->find($id);

                return $domain instanceof Domain ? $domain->toData()->toArray() : false;
            },
        );

        return is_array($cached) ? DomainData::fromArray($cached) : null;
    }

    public function defaultDomain(): DomainData
    {
        /** @var array<string, mixed> $resolved */
        $resolved = $this->cache->remember(
            $this->defaultKey(),
            $this->cacheTtlSeconds,
            static function (): array {
                $domain = Domain::query()
                    ->where('status', DomainStatus::Active->value)
                    ->where('is_system', true)
                    ->orderByDesc('is_default')
                    ->orderBy('id')
                    ->first();

                if ($domain instanceof Domain) {
                    return $domain->toData()->toArray();
                }

                $host = Domain::normalizeHost((string) config('domain.default_host', 'localhost'));
                $scheme = (string) config('domain.default_scheme', 'https');

                $created = Domain::query()->firstOrCreate(
                    ['host' => $host],
                    [
                        'scheme' => $scheme,
                        'is_system' => true,
                        'is_default' => true,
                        'status' => DomainStatus::Active,
                        'verified_at' => now(),
                    ],
                );

                return $created->toData()->toArray();
            },
        );

        return DomainData::fromArray($resolved);
    }

    /**
     * @return list<DomainData>
     */
    public function activeSystemDomains(): array
    {
        /** @var list<array<string, mixed>> $cached */
        $cached = $this->cache->remember(
            $this->systemListKey(),
            $this->cacheTtlSeconds,
            static fn (): array => array_values(
                Domain::query()
                    ->where('is_system', true)
                    ->where('status', DomainStatus::Active->value)
                    ->orderByDesc('is_default')
                    ->orderBy('host')
                    ->get()
                    ->map(static fn (Domain $domain): array => $domain->toData()->toArray())
                    ->all(),
            ),
        );

        return array_map(
            static fn (array $item): DomainData => DomainData::fromArray($item),
            $cached,
        );
    }

    /**
     * @return list<DomainData>
     */
    public function availableForUser(int $userId, ?int $workspaceId = null): array
    {
        return array_values(
            Domain::query()
                ->where('status', DomainStatus::Active->value)
                ->where(static function ($query) use ($userId, $workspaceId): void {
                    $query->where('is_system', true)
                        ->orWhere('user_id', $userId);

                    if ($workspaceId !== null) {
                        $query->orWhere('workspace_id', $workspaceId);
                    }
                })
                ->orderByDesc('is_default')
                ->orderByDesc('is_system')
                ->orderBy('host')
                ->get()
                ->map(static fn (Domain $domain): DomainData => $domain->toData())
                ->all(),
        );
    }

    /**
     * @return list<string>
     */
    public function allActiveHosts(): array
    {
        /** @var list<string> $hosts */
        $hosts = $this->cache->remember(
            $this->activeHostsKey(),
            $this->cacheTtlSeconds,
            static fn (): array => array_values(
                Domain::query()
                    ->where('status', DomainStatus::Active->value)
                    ->pluck('host')
                    ->map(static fn (mixed $host): string => Domain::normalizeHost((string) $host))
                    ->filter(static fn (string $host): bool => $host !== '')
                    ->all(),
            ),
        );

        return $hosts;
    }

    public function invalidateCache(?string $host = null, ?int $id = null): void
    {
        if ($host !== null && trim($host) !== '') {
            $this->cache->forget($this->hostKey(Domain::normalizeHost($host)));
        }

        if ($id !== null) {
            $this->cache->forget($this->idKey($id));
        }

        $this->cache->forget($this->defaultKey());
        $this->cache->forget($this->systemListKey());
        $this->cache->forget($this->activeHostsKey());
    }

    private function hostKey(string $normalizedHost): string
    {
        return $this->cachePrefix.'host:'.$normalizedHost;
    }

    private function idKey(int $id): string
    {
        return $this->cachePrefix.'id:'.$id;
    }

    private function defaultKey(): string
    {
        return $this->cachePrefix.'default';
    }

    private function systemListKey(): string
    {
        return $this->cachePrefix.'system_list';
    }

    private function activeHostsKey(): string
    {
        return $this->cachePrefix.'active_hosts';
    }
}
