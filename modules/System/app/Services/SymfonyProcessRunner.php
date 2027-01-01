<?php

declare(strict_types=1);

namespace Modules\System\Services;

use Modules\System\Contracts\ProcessRunner;
use Modules\System\Data\ProcessResultData;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

final class SymfonyProcessRunner implements ProcessRunner
{
    /**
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
    ): ProcessResultData {
        $process = new Process($command, $cwd, $env, null, $timeout);
        $start = microtime(true);

        try {
            if ($onOutput !== null) {
                $process->run(static function (string $type, string $buffer) use ($onOutput): void {
                    $onOutput($type === Process::ERR ? 'stderr' : 'stdout', $buffer);
                });
            } else {
                $process->run();
            }

            return new ProcessResultData(
                command: $command,
                exitCode: $process->getExitCode() ?? 1,
                output: $process->getOutput(),
                errorOutput: $process->getErrorOutput(),
                durationSeconds: round(microtime(true) - $start, 4),
            );
        } catch (ProcessTimedOutException $e) {
            return new ProcessResultData(
                command: $command,
                exitCode: 124,
                output: $process->getOutput(),
                errorOutput: "Process timed out after {$timeout}s: ".$e->getMessage(),
                durationSeconds: round(microtime(true) - $start, 4),
            );
        }
    }
}
