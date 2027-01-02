<?php

declare(strict_types=1);

namespace Modules\System\Providers;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Modules\System\Console\Commands\GitDeployCommand;
use Modules\System\Console\Commands\GitRollbackCommand;
use Modules\System\Console\Commands\GitStatusCommand;
use Modules\System\Console\Commands\InstallLockCommand;
use Modules\System\Console\Commands\SignReleaseCommand;
use Modules\System\Contracts\ArchiveExtractor;
use Modules\System\Contracts\EnvironmentWriter;
use Modules\System\Contracts\GitEngine;
use Modules\System\Contracts\ProcessRunner;
use Modules\System\Contracts\ReleaseVerifier;
use Modules\System\Http\Middleware\RedirectToInstallerIfUninstalled;
use Modules\System\Services\Ed25519ReleaseVerifier;
use Modules\System\Services\ProcessGitEngine;
use Modules\System\Services\SafeEnvWriter;
use Modules\System\Services\SafeZipArchiveExtractor;
use Modules\System\Services\SymfonyProcessRunner;

class SystemServiceProvider extends ServiceProvider
{
    protected string $name = 'System';

    protected string $nameLower = 'system';

    public function boot(Router $router): void
    {
        $router->pushMiddlewareToGroup('web', RedirectToInstallerIfUninstalled::class);

        $configPath = module_path($this->name, 'config/config.php');
        if (is_file($configPath)) {
            $this->mergeConfigFrom($configPath, $this->nameLower);
        }

        $viewsPath = module_path($this->name, 'resources/views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, $this->nameLower);
        }

        $this->loadMigrationsFrom(module_path($this->name, 'database/migrations'));

        if ($this->app->runningInConsole()) {
            $this->commands([
                SignReleaseCommand::class,
                InstallLockCommand::class,
                GitStatusCommand::class,
                GitDeployCommand::class,
                GitRollbackCommand::class,
            ]);
        }
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);

        $this->app->singleton(EnvironmentWriter::class, SafeEnvWriter::class);
        $this->app->singleton(ReleaseVerifier::class, Ed25519ReleaseVerifier::class);
        $this->app->singleton(ArchiveExtractor::class, SafeZipArchiveExtractor::class);
        $this->app->singleton(ProcessRunner::class, SymfonyProcessRunner::class);
        $this->app->singleton(GitEngine::class, ProcessGitEngine::class);
    }
}
