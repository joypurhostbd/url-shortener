<?php

declare(strict_types=1);

namespace Modules\Team\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Team\Models\WorkspaceInvitation;
use Modules\Team\Models\WorkspaceMember;

final class AcceptInvitationAction
{
    public function execute(User $user, string $rawToken): WorkspaceMember
    {
        $hash = hash('sha256', trim($rawToken));

        $invitation = WorkspaceInvitation::query()
            ->where('token_hash', $hash)
            ->whereNull('accepted_at')
            ->first();

        if (! $invitation instanceof WorkspaceInvitation) {
            throw ValidationException::withMessages(['token' => 'This invitation is invalid or has already been used.']);
        }

        if ($invitation->expires_at->isPast()) {
            throw ValidationException::withMessages(['token' => 'This invitation has expired.']);
        }

        if (strtolower($user->email) !== strtolower($invitation->email)) {
            throw ValidationException::withMessages(['token' => 'This invitation was issued for a different email address.']);
        }

        return DB::transaction(static function () use ($user, $invitation): WorkspaceMember {
            $member = WorkspaceMember::query()->updateOrCreate(
                [
                    'workspace_id' => $invitation->workspace_id,
                    'user_id' => $user->id,
                ],
                [
                    'role' => $invitation->role,
                ],
            );

            $invitation->update(['accepted_at' => now()]);

            return $member;
        });
    }
}
