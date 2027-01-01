<?php

use App\Http\Middleware\EnsureRegistrationEnabled;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Modules\Localization\Http\Middleware\ApplyActiveLocale;
use Modules\System\Http\Middleware\RedirectToInstallerIfUninstalled;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            RedirectToInstallerIfUninstalled::class,
            ApplyActiveLocale::class,
            EnsureRegistrationEnabled::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'webhooks/billing/*',
            'webhooks/integrations/*',
            'webhooks/system/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
