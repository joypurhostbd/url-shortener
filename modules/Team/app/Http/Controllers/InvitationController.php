<?php

declare(strict_types=1);

namespace Modules\Team\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Modules\Team\Actions\AcceptInvitationAction;
use Modules\Team\Contracts\WorkspaceContext;
use Modules\Team\Models\Workspace;

final class InvitationController extends Controller
{
    public function accept(string $token, AcceptInvitationAction $accepter, WorkspaceContext $context): RedirectResponse
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return redirect()->route('login');
        }

        $member = $accepter->execute($user, $token);
        $workspace = Workspace::query()->find($member->workspace_id);

        if ($workspace instanceof Workspace) {
            $context->switchTo($user, $workspace->public_id);
        }

        return redirect()->route('team.index')->with('status', 'Joined workspace successfully.');
    }
}
