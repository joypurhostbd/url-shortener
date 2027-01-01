<?php

declare(strict_types=1);

namespace Modules\Team\Data;

use Modules\Team\Enums\WorkspaceRole;

final readonly class WorkspaceData
{
    public function __construct(
        public int $id,
        public string $publicId,
        public int $ownerUserId,
        public string $name,
        public string $slug,
        public bool $isPersonal,
        public WorkspaceRole $role,
    ) {}
}
