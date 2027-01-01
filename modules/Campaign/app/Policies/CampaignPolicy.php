<?php

declare(strict_types=1);

namespace Modules\Campaign\Policies;

use App\Enums\RoleName;
use App\Models\User;
use Modules\Campaign\Models\Campaign;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;

final class CampaignPolicy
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

    public function view(User $user, Campaign $campaign): bool
    {
        return $campaign->user_id === $user->id
            || $this->workspaceContext->canPerform($user, $campaign->workspace_id, WorkspacePermission::View);
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $campaign->user_id === $user->id
            || $this->workspaceContext->canPerform($user, $campaign->workspace_id, WorkspacePermission::Edit);
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return $this->update($user, $campaign);
    }
}
