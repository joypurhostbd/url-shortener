<?php

declare(strict_types=1);

namespace Modules\System\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\System\Actions\RunWebInstallAction;
use Modules\System\Services\SystemRequirementsChecker;

final class SystemController extends Controller
{
    public function index(Request $request, SystemRequirementsChecker $checker): View
    {
        $dbStatus = $checker->checkDatabaseConnection();
        $token = '';
        foreach ([$request->query('token'), $request->header('X-Installer-Token')] as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                $token = trim($candidate);
                break;
            }
        }

        return view('system::install', [
            'checks' => $checker->checkAll(),
            'allPassed' => $checker->allPassed(),
            'dbConnected' => $dbStatus['connected'],
            'dbDetail' => $dbStatus['detail'],
            'hasViteManifest' => is_file(public_path('build/manifest.json')),
            'appUrl' => (string) config('app.url', 'http://localhost'),
            'appName' => (string) config('app.name', 'JoypurHost Shortener'),
            'installToken' => $token,
            'envWritable' => is_writable(base_path()),
        ]);
    }

    public function complete(Request $request, RunWebInstallAction $installer): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:120'],
            'app_url' => ['required', 'url:http,https', 'max:255'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:255'],
            'admin_password' => ['required', 'string', 'min:12', 'confirmed'],
            'write_env' => ['nullable', 'boolean'],
        ]);

        $envUpdates = [];
        $envPath = null;

        if ((bool) ($validated['write_env'] ?? false) && is_writable(base_path())) {
            $envPath = base_path('.env');
            $envUpdates = [
                'APP_NAME' => (string) $validated['app_name'],
                'APP_URL' => rtrim((string) $validated['app_url'], '/'),
            ];
        }

        $installer->execute(
            adminName: (string) $validated['admin_name'],
            adminEmail: (string) $validated['admin_email'],
            adminPassword: (string) $validated['admin_password'],
            envUpdates: $envUpdates,
            envPath: $envPath,
            runMigrations: true,
        );

        return redirect()->route('login')->with('status', 'Installation completed and locked. Sign in with your Super Admin account.');
    }
}
