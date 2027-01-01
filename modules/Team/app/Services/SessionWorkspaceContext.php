<?php

declare(strict_types=1);

namespace Modules\Team\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Data\WorkspaceData;
use Modules\Team\Enums\WorkspacePermission;
use Modules\Team\Enums\WorkspaceRole;
use Modules\Team\Models\Workspace;
use Modules\Team\Models\WorkspaceMember;

final class SessionWorkspaceContext implements WorkspaceContext
{
    public function currentFor(User $user): WorkspaceData
    {
        $sessionKey = (string) config('team.session_key', 'active_workspace_id');
        $activeId = session()->get($sessionKey);

        if (is_numeric($activeId)) {
            $membership = WorkspaceMember::query()
                ->with('workspace')
                ->where('user_id', $user->id)
                ->where('workspace_id', (int) $activeId)
                ->first();

            if ($membership instanceof WorkspaceMember && $membership->workspace instanceof Workspace) {
                return $this->toData($membership->workspace, $membership->role);
            }
        }

        $first = WorkspaceMember::query()
            ->with('workspace')
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->first();

        if ($first instanceof WorkspaceMember && $first->workspace instanceof Workspace) {
            session()->put($sessionKey, $first->workspace_id);

            return $this->toData($first->workspace, $first->role);
        }

        $personal = $this->createPersonalWorkspace($user);
        session()->put($sessionKey, $personal->id);

        return $this->toData($personal, WorkspaceRole::Owner);
    }

    /**
     * @throws AuthorizationException
     */
    public function switchTo(User $user, string $workspacePublicId): WorkspaceData
    {
        $workspace = Workspace::query()->where('public_id', $workspacePublicId)->firstOrFail();

        $membership = WorkspaceMember::query()
            ->where('workspace_id', $workspace->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $membership instanceof WorkspaceMember) {
            throw new AuthorizationException('You do not belong to the requested workspace.');
        }

        session()->put((string) config('team.session_key', 'active_workspace_id'), $workspace->id);

        return $this->toData($workspace, $membership->role);
    }

    /**
     * @return list<WorkspaceData>
     */
    public function workspacesFor(User $user): array
    {
        // Ensure personal workspace exists
        $this->currentFor($user);

        $memberships = WorkspaceMember::query()
            ->with('workspace')
            ->where('user_id', $user->id)
            ->orderBy('id')
            ->get();

        $list = [];
        foreach ($memberships as $membership) {
            if ($membership->workspace instanceof Workspace) {
                $list[] = $this->toData($membership->workspace, $membership->role);
            }
        }

        return $list;
    }

    /**
     * @return list<int>
     */
    public function memberWorkspaceIds(User $user): array
    {
        return array_values(
            WorkspaceMember::query()
                ->where('user_id', $user->id)
                ->pluck('workspace_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all(),
        );
    }

    public function canPerform(User $user, ?int $workspaceId, WorkspacePermission $permission): bool
    {
        if ($workspaceId === null) {
            return false;
        }

        $membership = WorkspaceMember::query()
            ->where('workspace_id', $workspaceId)
            ->where('user_id', $user->id)
            ->first();

        return $membership instanceof WorkspaceMember && $membership->role->allows($permission);
    }

    private function createPersonalWorkspace(User $user): Workspace
    {
        return DB::transaction(static function () use ($user): Workspace {
            $baseSlug = Str::slug($user->name) ?: 'workspace';
            $slug = $baseSlug.'-'.strtolower(Str::random(6));

            $workspace = Workspace::query()->create([
                'owner_user_id' => $user->id,
                'name' => $user->name."'s Workspace",
                'slug' => $slug,
                'is_personal' => true,
            ]);

            WorkspaceMember::query()->create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => WorkspaceRole::Owner,
            ]);

            return $workspace;
        });
    }

    private function toData(Workspace $workspace, WorkspaceRole $role): WorkspaceData
    {
        return new WorkspaceData(
            id: $workspace->id,
            publicId: $workspace->public_id,
            ownerUserId: $workspace->owner_user_id,
            name: $workspace->name,
            slug: $workspace->slug,
            isPersonal: $workspace->is_personal,
            role: $role,
        );
    }
}
