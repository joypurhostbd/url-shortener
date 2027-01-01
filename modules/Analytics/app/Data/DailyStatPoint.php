<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

final readonly class DailyStatPoint
{
    public function __construct(
        public string $date,
        public int $totalHits,
        public int $uniqueHits,
        public int $botHits,
    ) {}
}
