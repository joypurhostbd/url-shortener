<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class ProcessResultData
{
    /**
     * @param  list<string>  $command
     */
    public function __construct(
        public array $command,
        public int $exitCode,
        public string $output,
        public string $errorOutput,
        public float $durationSeconds,
    ) {}

    public function isSuccessful(): bool
    {
        return $this->exitCode === 0;
    }

    public function combinedOutput(): string
    {
        return trim($this->output.($this->errorOutput !== '' ? "\n".$this->errorOutput : ''));
    }
}
