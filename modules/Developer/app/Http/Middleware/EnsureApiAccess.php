<?php

declare(strict_types=1);

namespace Modules\Developer\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\PlanFeature;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Symfony\Component\HttpFoundation\Response;

final class EnsureApiAccess
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly EntitlementChecker $entitlements,
    ) {}

    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        if (! $this->features->enabled(Feature::Api)) {
            return response()->json([
                'message' => 'The REST API is currently disabled by the administrator.',
            ], 403);
        }

        $user = $request->user();
        if ($user instanceof User && ! $this->entitlements->hasFeature($user->id, null, PlanFeature::ApiAccess)) {
            return response()->json([
                'message' => 'REST API access is not included in your current plan. Please upgrade to continue.',
            ], 403);
        }

        if ($ability !== null && $user instanceof User && ! $user->tokenCan($ability)) {
            return response()->json([
                'message' => "This API token lacks the required [{$ability}] ability.",
            ], 403);
        }

        return $next($request);
    }
}
