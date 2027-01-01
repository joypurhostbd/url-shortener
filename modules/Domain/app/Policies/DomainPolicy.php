<?php

declare(strict_types=1);

namespace Modules\Domain\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Domain\Models\Domain;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class DomainPolicy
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

    public function view(User $user, Domain $domain): bool
    {
        if ($domain->is_system) {
            return true;
        }

        if ($domain->user_id === $user->id) {
            return true;
        }

        return $this->workspaceContext->canPerform($user, $domain->workspace_id, WorkspacePermission::View);
    }

    public function update(User $user, Domain $domain): bool
    {
        if ($domain->is_system) {
            return false;
        }

        if ($domain->user_id === $user->id) {
            return true;
        }

        return $this->workspaceContext->canPerform($user, $domain->workspace_id, WorkspacePermission::Edit);
    }

    public function delete(User $user, Domain $domain): bool
    {
        return $this->update($user, $domain);
    }
}
