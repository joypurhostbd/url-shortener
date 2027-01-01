<?php

declare(strict_types=1);

namespace Modules\Developer\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Domain\Contracts\DomainResolver;
use Modules\Domain\Data\DomainData;
use Modules\Team\Contracts\WorkspaceContext;

final class ApiAccountController extends Controller
{
    public function me(
        Request $request,
        EntitlementChecker $entitlements,
        WorkspaceContext $workspaces,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $plan = $entitlements->activePlanFor($user->id);
        $workspace = $workspaces->currentFor($user);

        return response()->json([
            'data' => [
                'public_id' => $user->public_id,
                'name' => $user->name,
                'email' => $user->email,
                'workspace' => [
                    'public_id' => $workspace->publicId,
                    'name' => $workspace->name,
                ],
                'plan' => $plan !== null ? [
                    'slug' => $plan->slug,
                    'name' => $plan->name,
                    'limits' => $plan->limits,
                    'features' => $plan->features,
                ] : null,
            ],
        ]);
    }

    public function domains(
        Request $request,
        DomainResolver $domains,
        WorkspaceContext $workspaces,
    ): JsonResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $workspace = $workspaces->currentFor($user);

        $list = array_map(
            static fn (DomainData $domain): array => [
                'id' => $domain->id,
                'public_id' => $domain->publicId,
                'host' => $domain->host,
                'scheme' => $domain->scheme,
                'is_system' => $domain->isSystem,
                'is_default' => $domain->isDefault,
            ],
            $domains->availableForUser($user->id, $workspace->id),
        );

        return response()->json(['data' => $list]);
    }
}
