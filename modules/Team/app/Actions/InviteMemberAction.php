<?php

declare(strict_types=1);

namespace Modules\Team\Actions;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;
use Modules\Team\Enums\WorkspaceRole;
use Modules\Team\Models\WorkspaceInvitation;

final class InviteMemberAction
{
    public function __construct(
        private readonly WorkspaceContext $context,
    ) {}

    /**
     * Create a hashed invitation token and return [invitation, rawToken].
     *
     * @return array{invitation: WorkspaceInvitation, token: string}
     *
     * @throws AuthorizationException
     */
    public function execute(User $actor, int $workspaceId, string $email, WorkspaceRole $role): array
    {
        if (! $this->context->canPerform($actor, $workspaceId, WorkspacePermission::ManageTeam)) {
            throw new AuthorizationException('You do not have permission to invite members to this workspace.');
        }

        if ($role === WorkspaceRole::Owner) {
            throw ValidationException::withMessages(['role' => 'Cannot invite directly as Owner.']);
        }

        $normalizedEmail = strtolower(trim($email));

        if (! filter_var($normalizedEmail, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withMessages(['email' => 'A valid email address is required.']);
        }

        $rawToken = bin2hex(random_bytes(32));
        $ttlDays = max(1, (int) config('team.invitation_ttl_days', 7));

        $invitation = WorkspaceInvitation::query()->create([
            'workspace_id' => $workspaceId,
            'email' => $normalizedEmail,
            'role' => $role,
            'token_hash' => hash('sha256', $rawToken),
            'invited_by_user_id' => $actor->id,
            'expires_at' => now()->addDays($ttlDays),
        ]);

        return [
            'invitation' => $invitation,
            'token' => $rawToken,
        ];
    }
}
