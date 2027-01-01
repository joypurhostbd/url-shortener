<?php

declare(strict_types=1);

namespace Modules\System\Data;

final readonly class HealthCheckData
{
    public function __construct(
        public string $name,
        public string $status,
        public string $detail,
    ) {}
}
