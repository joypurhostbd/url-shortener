<?php

declare(strict_types=1);

namespace Modules\Splash\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Splash\Models\SplashPage;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class SplashPagePolicy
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

    public function view(User $user, SplashPage $page): bool
    {
        return $page->user_id === $user->id
            || $this->workspaceContext->canPerform($user, $page->workspace_id, WorkspacePermission::View);
    }

    public function update(User $user, SplashPage $page): bool
    {
        return $page->user_id === $user->id
            || $this->workspaceContext->canPerform($user, $page->workspace_id, WorkspacePermission::Edit);
    }

    public function delete(User $user, SplashPage $page): bool
    {
        return $this->update($user, $page);
    }
}
