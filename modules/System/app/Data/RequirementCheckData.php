<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class RequirementCheckData
{
    public function __construct(
        public string $name,
        public bool $passed,
        public string $current,
        public string $required,
    ) {}
}
