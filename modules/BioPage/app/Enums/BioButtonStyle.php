<?php

declare(strict_types=1);

namespace Modules\BioPage\Enums;

enum BioButtonStyle: string
{
    case Rounded = 'rounded';
    case Pill = 'pill';
    case Square = 'square';

    public function label(): string
    {
        return match ($this) {
            self::Rounded => 'Rounded',
            self::Pill => 'Pill',
            self::Square => 'Square',
        };
    }

    public function radiusCss(): string
    {
        return match ($this) {
            self::Rounded => '0.75rem',
            self::Pill => '9999px',
            self::Square => '0.25rem',
        };
    }
}
