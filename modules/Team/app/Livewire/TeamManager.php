<?php

declare(strict_types=1);

namespace Modules\Team\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Modules\Team\Actions\CreateWorkspaceAction;
use Modules\Team\Actions\InviteMemberAction;
use Modules\Team\Actions\RemoveMemberAction;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Enums\WorkspacePermission;
use Modules\Team\Enums\WorkspaceRole;
use Modules\Team\Models\WorkspaceInvitation;
use Modules\Team\Models\WorkspaceMember;

class TeamManager extends Component
{
    public string $new_workspace_name = '';

    public string $invite_email = '';

    public string $invite_role = 'editor';

    public ?string $lastInviteUrl = null;

    public ?string $flashMessage = null;

    public function createWorkspace(CreateWorkspaceAction $creator, WorkspaceContext $context): void
    {
        $user = $this->authenticatedUser();

        $this->validate([
            'new_workspace_name' => ['required', 'string', 'max:120'],
        ]);

        $workspace = $creator->execute($user, $this->new_workspace_name);
        $context->switchTo($user, $workspace->public_id);

        $this->new_workspace_name = '';
        $this->flashMessage = 'Workspace created and activated.';
    }

    public function switchWorkspace(string $publicId, WorkspaceContext $context): void
    {
        $context->switchTo($this->authenticatedUser(), $publicId);
        $this->flashMessage = 'Switched active workspace.';
    }

    public function sendInvite(InviteMemberAction $inviter, WorkspaceContext $context): void
    {
        $user = $this->authenticatedUser();
        $current = $context->currentFor($user);

        $this->validate([
            'invite_email' => ['required', 'email', 'max:255'],
            'invite_role' => ['required', 'in:admin,editor,viewer'],
        ]);

        $result = $inviter->execute(
            actor: $user,
            workspaceId: $current->id,
            email: $this->invite_email,
            role: WorkspaceRole::from($this->invite_role),
        );

        $this->lastInviteUrl = route('team.invitations.accept', ['token' => $result['token']]);
        $this->invite_email = '';
        $this->flashMessage = 'Invitation created! Share the secure invite link below with your teammate.';
    }

    public function removeMember(int $userId, RemoveMemberAction $remover, WorkspaceContext $context): void
    {
        $user = $this->authenticatedUser();
        $current = $context->currentFor($user);

        $remover->execute($user, $current->id, $userId);
        $this->flashMessage = 'Member removed from workspace.';
    }

    public function render(WorkspaceContext $context): View
    {
        $user = $this->authenticatedUser();
        $current = $context->currentFor($user);
        $workspaces = $context->workspacesFor($user);
        $canManage = $context->canPerform($user, $current->id, WorkspacePermission::ManageTeam);

        $members = WorkspaceMember::query()
            ->where('workspace_id', $current->id)
            ->orderBy('id')
            ->get();

        $userIds = $members->pluck('user_id')->all();
        $usersById = User::query()->whereIn('id', $userIds)->get()->keyBy('id');

        $pendingInvites = WorkspaceInvitation::query()
            ->where('workspace_id', $current->id)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();

        return view('team::livewire.team-manager', [
            'current' => $current,
            'workspaces' => $workspaces,
            'canManage' => $canManage,
            'members' => $members,
            'usersById' => $usersById,
            'pendingInvites' => $pendingInvites,
        ]);
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
