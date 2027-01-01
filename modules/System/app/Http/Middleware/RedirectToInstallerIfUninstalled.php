<?php

declare(strict_types=1);

namespace Modules\System\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\System\Services\InstallerState;
use Symfony\Component\HttpFoundation\Response;

final class RedirectToInstallerIfUninstalled
{
    public function __construct(
        private readonly InstallerState $state,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->isMethod('GET')
            && $request->path() === '/'
            && ! app()->environment('testing')
            && ! $this->state->isInstalled()
        ) {
            $params = [];
            $token = $request->query('token');
            if (is_string($token) && trim($token) !== '') {
                $params['token'] = trim($token);
            }

            return redirect()->route('system.install.index', $params);
        }

        return $next($request);
    }
}
