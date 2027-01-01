<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class PipelineStepData
{
    /**
     * @param  list<string>  $command
     * @param  array<string, string|null>|null  $env
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $type,
        public array $command,
        public int $timeout = 300,
        public bool $continueOnFailure = false,
        public ?array $env = null,
    ) {}
}
