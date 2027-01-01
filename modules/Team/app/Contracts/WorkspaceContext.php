<?php

declare(strict_types=1);

namespace Modules\Team\Contracts;

use App\Models\User;
use Modules\Team\Data\WorkspaceData;
use Modules\Team\Enums\WorkspacePermission;

interface WorkspaceContext
{
    public function currentFor(User $user): WorkspaceData;

    public function switchTo(User $user, string $workspacePublicId): WorkspaceData;

    /**
     * @return list<WorkspaceData>
     */
    public function workspacesFor(User $user): array;

    /**
     * @return list<int>
     */
    public function memberWorkspaceIds(User $user): array;

    public function canPerform(User $user, ?int $workspaceId, WorkspacePermission $permission): bool;
}
