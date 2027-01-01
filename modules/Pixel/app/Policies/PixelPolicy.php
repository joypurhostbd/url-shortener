<?php

declare(strict_types=1);

namespace Modules\Pixel\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Pixel\Models\Pixel;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class PixelPolicy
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

    public function view(User $user, Pixel $pixel): bool
    {
        return $pixel->user_id === $user->id
            || $this->workspaceContext->canPerform($user, $pixel->workspace_id, WorkspacePermission::View);
    }

    public function update(User $user, Pixel $pixel): bool
    {
        return $pixel->user_id === $user->id
            || $this->workspaceContext->canPerform($user, $pixel->workspace_id, WorkspacePermission::Edit);
    }

    public function delete(User $user, Pixel $pixel): bool
    {
        return $this->update($user, $pixel);
    }
}
