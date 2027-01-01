<?php

declare(strict_types=1);

namespace Modules\Link\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Link\Models\Link;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class LinkPolicy
{
    public function __construct(
        private readonly WorkspaceContext $workspaceContext,
    ) {}

    public function before(User $user): ?bool
    {
        if ($user->hasAnyRole(RoleName::adminPanelRoles())) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Link $link): bool
    {
        if ($link->user_id !== null && $link->user_id === $user->id) {
            return true;
        }

        return $this->workspaceContext->canPerform($user, $link->workspace_id, WorkspacePermission::View);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Link $link): bool
    {
        if ($link->user_id !== null && $link->user_id === $user->id) {
            return true;
        }

        return $this->workspaceContext->canPerform($user, $link->workspace_id, WorkspacePermission::Edit);
    }

    public function delete(User $user, Link $link): bool
    {
        if ($link->user_id !== null && $link->user_id === $user->id) {
            return true;
        }

        return $this->workspaceContext->canPerform($user, $link->workspace_id, WorkspacePermission::Delete);
    }
}
