<?php

declare(strict_types=1);

namespace Modules\QrCode\Enums;

use Endroid\QrCode\RoundBlockSizeMode;

enum QrBlockShape: string
{
    case Margin = 'margin';
    case Enlarge = 'enlarge';
    case None = 'none';

    public function label(): string
    {
        return match ($this) {
            self::Margin => 'Balanced Margin',
            self::Enlarge => 'Crisp Enlarged Blocks',
            self::None => 'Classic Compact',
        };
    }

    public function toEndroid(): RoundBlockSizeMode
    {
        return match ($this) {
            self::Margin => RoundBlockSizeMode::Margin,
            self::Enlarge => RoundBlockSizeMode::Enlarge,
            self::None => RoundBlockSizeMode::None,
        };
    }
}
