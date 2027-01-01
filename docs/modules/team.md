# Team Module (`modules/Team`)

Provides workspace-scoped single-database multi-tenancy (ADR-0002), team collaboration, role-based permissions, and secure hashed email invitations.

## Owned Database Tables

| Table | Purpose | Key Columns |
|---|---|---|
| `workspaces` | Personal and team workspaces | `public_id` (ULID), `owner_user_id` (FK), `name`, `slug` (unique), `is_personal`, `deleted_at` |
| `workspace_members` | Workspace membership and RBAC role | `workspace_id`, `user_id` (unique pair), `role` (`owner`, `admin`, `editor`, `viewer`) |
| `workspace_invitations` | Pending/accepted team invites | `public_id` (ULID), `workspace_id`, `email`, `role`, `token_hash` (SHA-256 unique), `invited_by_user_id`, `expires_at`, `accepted_at` |

## Public Contracts, Enums & DTOs

- **`Modules\Team\Contracts\WorkspaceContext`** (`SessionWorkspaceContext`):
  - `currentFor(User $user): WorkspaceData` — auto-provisions personal workspace if absent.
  - `switchTo(User $user, string $workspacePublicId): WorkspaceData` — verifies membership (`AuthorizationException` for outsiders) and stores active workspace in session.
  - `workspacesFor(User $user): list<WorkspaceData>`
  - `memberWorkspaceIds(User $user): list<int>`
  - `canPerform(User $user, ?int $workspaceId, WorkspacePermission $permission): bool`
- **Enums:** `WorkspaceRole` (`owner`, `admin`, `editor`, `viewer`), `WorkspacePermission` (`view`, `edit`, `delete`, `manage_team`).
- **Actions:** `CreateWorkspaceAction`, `InviteMemberAction`, `AcceptInvitationAction`, `RemoveMemberAction`.

## Security & UI

- Invitation tokens are generated with 32 bytes of cryptographic randomness; only `SHA-256` digests (`token_hash`) are stored. Acceptance enforces exact email match, non-expiry, and one-time use.
- Livewire 4 `TeamManager` (`/team`) and invitation acceptance controller (`/invitations/{token}`).
- Filament 5 `TeamFilamentPlugin` registers `WorkspaceResource` at `/admin/workspaces`.
