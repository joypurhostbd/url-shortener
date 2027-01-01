<?php

declare(strict_types=1);

namespace Modules\Campaign\Enums;

enum RotatorMode: string
{
    case Sequential = 'sequential';
    case Weighted = 'weighted';

    public function label(): string
    {
        return match ($this) {
            self::Sequential => 'Sequential (Round-Robin)',
            self::Weighted => 'Weighted Random',
        };
    }
}
