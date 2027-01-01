<?php

declare(strict_types=1);

namespace Modules\System\Contracts;

use Modules\System\Enums\GitDeployStrategy;
use Modules\System\Models\SystemGitDeployment;

interface GitDeploymentStrategy
{
    public function strategy(): GitDeployStrategy;

    /**
     * Execute a forward Git deployment for the given deployment record.
     *
     * @param  (callable(string $key, string $name, string $type, callable(): array{exit_code: int, output: string}): void)  $recordStep
     */
    public function deploy(SystemGitDeployment $deployment, callable $recordStep): void;

    /**
     * Roll back to a previous target deployment (commit hash or release directory).
     *
     * @param  (callable(string $key, string $name, string $type, callable(): array{exit_code: int, output: string}): void)  $recordStep
     */
    public function rollback(SystemGitDeployment $rollbackDeployment, SystemGitDeployment $targetDeployment, callable $recordStep): void;
}
