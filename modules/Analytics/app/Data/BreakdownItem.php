<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

final readonly class BreakdownItem
{
    public function __construct(
        public string $label,
        public int $count,
    ) {}
}
