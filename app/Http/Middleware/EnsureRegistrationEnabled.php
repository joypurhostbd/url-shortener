<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Enums\Feature;
use Symfony\Component\HttpFoundation\Response;

final class EnsureRegistrationEnabled
{
    public function __construct(
        private readonly FeatureManager $features,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('register')) {
            if ($this->features->enabled(Feature::PrivateMode) || ! $this->features->enabled(Feature::Registration)) {
                abort(403, 'Public user registration is currently disabled.');
            }
        }

        return $next($request);
    }
}
