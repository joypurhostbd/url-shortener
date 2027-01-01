<?php

declare(strict_types=1);

namespace Modules\System\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\System\Services\InstallerState;
use Symfony\Component\HttpFoundation\Response;

final class EnsureNotInstalled
{
    public function __construct(
        private readonly InstallerState $state,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->state->isInstalled()) {
            abort(404);
        }

        $expectedToken = trim((string) config('system.installer.install_token', ''));
        if ($expectedToken !== '') {
            $provided = '';
            foreach ([$request->query('token'), $request->input('install_token'), $request->header('X-Installer-Token')] as $candidate) {
                if (is_string($candidate) && trim($candidate) !== '') {
                    $provided = trim($candidate);
                    break;
                }
            }

            if ($provided === '' || ! hash_equals($expectedToken, $provided)) {
                abort(403, 'Valid INSTALLER_TOKEN is required to access the web installer.');
            }
        }

        return $next($request);
    }
}
