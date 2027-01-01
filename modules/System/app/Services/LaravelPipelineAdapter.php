<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Modules\System\Contracts\ProcessRunner;
use Modules\System\Data\PipelineStepData;

final class LaravelPipelineAdapter
{
    public function __construct(
        private readonly ProcessRunner $runner,
        private readonly GitSettings $settings,
    ) {}

    /**
     * Build ordered pre-activation Laravel build & migration steps.
     *
     * @return list<PipelineStepData>
     */
    public function buildPreActivationSteps(string $workspacePath): array
    {
        $steps = [];
        $php = PHP_BINARY;
        $composer = trim((string) config('system.git.composer_bin', 'composer')) ?: 'composer';
        $npm = trim((string) config('system.git.npm_bin', 'npm')) ?: 'npm';
        $timeout = max(60, min(600, (int) config('system.git.command_timeout', 600)));

        if ($this->settings->runComposer() && is_file($workspacePath.DIRECTORY_SEPARATOR.'composer.json')) {
            $steps[] = new PipelineStepData(
                key: 'composer_install',
                name: 'Install Composer Dependencies',
                type: 'dependency',
                command: [$composer, 'install', '--no-dev', '--prefer-dist', '--optimize-autoloader', '--no-interaction'],
                timeout: $timeout,
            );
        }

        if ($this->settings->runNpmBuild() && is_file($workspacePath.DIRECTORY_SEPARATOR.'package.json')) {
            $steps[] = new PipelineStepData(
                key: 'npm_ci',
                name: 'Install Frontend Dependencies',
                type: 'dependency',
                command: [$npm, 'ci', '--no-audit', '--no-fund'],
                timeout: min(300, $timeout),
            );

            $steps[] = new PipelineStepData(
                key: 'npm_build',
                name: 'Build Frontend Assets (Vite)',
                type: 'build',
                command: [$npm, 'run', 'build'],
                timeout: min(300, $timeout),
            );
        }

        if (is_file($workspacePath.DIRECTORY_SEPARATOR.'artisan') && ! is_link($workspacePath.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'storage')) {
            $steps[] = new PipelineStepData(
                key: 'storage_link',
                name: 'Ensure Public Storage Symlink',
                type: 'release',
                command: [$php, 'artisan', 'storage:link', '--no-interaction'],
                timeout: 30,
                continueOnFailure: true,
            );
        }

        if ($this->settings->runMigrations() && is_file($workspacePath.DIRECTORY_SEPARATOR.'artisan')) {
            $steps[] = new PipelineStepData(
                key: 'artisan_migrate',
                name: 'Run Database Migrations',
                type: 'migration',
                command: [$php, 'artisan', 'migrate', '--force', '--no-interaction'],
                timeout: min(300, $timeout),
            );
        }

        if ($this->settings->runOptimize() && is_file($workspacePath.DIRECTORY_SEPARATOR.'artisan')) {
            $steps[] = new PipelineStepData(
                key: 'artisan_optimize',
                name: 'Optimize Framework Caches',
                type: 'cache',
                command: [$php, 'artisan', 'optimize'],
                timeout: min(120, $timeout),
            );
        }

        return $steps;
    }

    /**
     * Build post-activation service steps (executed strictly AFTER release activation or rollback).
     *
     * @return list<PipelineStepData>
     */
    public function buildPostActivationSteps(string $workspacePath): array
    {
        $steps = [];
        $php = PHP_BINARY;

        if ($this->settings->runQueueRestart() && is_file($workspacePath.DIRECTORY_SEPARATOR.'artisan')) {
            $steps[] = new PipelineStepData(
                key: 'queue_restart',
                name: 'Signal Queue Workers Restart',
                type: 'service',
                command: [$php, 'artisan', 'queue:restart'],
                timeout: 60,
                continueOnFailure: true,
            );
        }

        return $steps;
    }

    /**
     * Build lightweight post-rollback cache refresh & worker restart steps.
     *
     * @return list<PipelineStepData>
     */
    public function buildRollbackRefreshSteps(string $workspacePath): array
    {
        $steps = [];
        $php = PHP_BINARY;

        if (is_file($workspacePath.DIRECTORY_SEPARATOR.'artisan')) {
            $steps[] = new PipelineStepData(
                key: 'rollback_optimize_clear',
                name: 'Clear Compiled Framework Caches',
                type: 'cache',
                command: [$php, 'artisan', 'optimize:clear'],
                timeout: 60,
                continueOnFailure: true,
            );
        }

        return array_merge($steps, $this->buildPostActivationSteps($workspacePath));
    }

    public function healthCheck(string $workspacePath): bool
    {
        $artisan = $workspacePath.DIRECTORY_SEPARATOR.'artisan';
        if (! is_file($artisan)) {
            return is_dir($workspacePath);
        }

        $result = $this->runner->run([PHP_BINARY, 'artisan', '--version'], $workspacePath, null, 30);

        return $result->isSuccessful();
    }
}
