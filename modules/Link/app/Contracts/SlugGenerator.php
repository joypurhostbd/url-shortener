<?php

declare(strict_types=1);

namespace Modules\Link\Contracts;

interface SlugGenerator
{
    public function generate(int $domainId, ?int $length = null): string;

    public function isReserved(string $slug): bool;

    public function isValidFormat(string $slug): bool;
}
