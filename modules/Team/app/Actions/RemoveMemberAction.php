<?php

declare(strict_types=1);

namespace Modules\Team\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;
use Modules\Team\Enums\WorkspaceRole;
use Modules\Team\Models\WorkspaceMember;

final class RemoveMemberAction
{
    public function __construct(
        private readonly WorkspaceContext $context,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function execute(User $actor, int $workspaceId, int $targetUserId): void
    {
        if (! $this->context->canPerform($actor, $workspaceId, WorkspacePermission::ManageTeam)) {
            throw new AuthorizationException('You do not have permission to remove team members.');
        }

        $member = WorkspaceMember::query()
            ->where('workspace_id', $workspaceId)
            ->where('user_id', $targetUserId)
            ->firstOrFail();

        if ($member->role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages(['member' => 'The workspace owner cannot be removed.']);
        }

        $member->delete();
    }
}
