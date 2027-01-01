<?php

declare(strict_types=1);

namespace Modules\Domain\Contracts;

use Modules\Domain\Data\DomainData;

interface DomainResolver
{
    public function resolveByHost(string $host): ?DomainData;

    public function resolveById(int $id): ?DomainData;

    public function defaultDomain(): DomainData;

    /**
     * @return list<DomainData>
     */
    public function activeSystemDomains(): array;

    /**
     * System domains plus verified custom domains accessible to the user or workspace.
     *
     * @return list<DomainData>
     */
    public function availableForUser(int $userId, ?int $workspaceId = null): array;

    /**
     * All active hostnames managed by the platform (used for loop prevention).
     *
     * @return list<string>
     */
    public function allActiveHosts(): array;

    public function invalidateCache(?string $host = null, ?int $id = null): void;
}
