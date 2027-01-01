<?php

declare(strict_types=1);

namespace Modules\System\Contracts;

use Modules\System\Data\ProcessResultData;

interface ProcessRunner
{
    /**
     * Execute a command as an explicit argument list (never via raw shell interpolation).
     *
     * @param  list<string>  $command
     * @param  array<string, string|null>|null  $env
     * @param  (callable(string $type, string $buffer): void)|null  $onOutput
     */
    public function run(
        array $command,
        ?string $cwd = null,
        ?array $env = null,
        ?int $timeout = 300,
        ?callable $onOutput = null,
    ): ProcessResultData;
}
