<?php

declare(strict_types=1);

namespace Modules\QrCode\Enums;

use Endroid\QrCode\ErrorCorrectionLevel;

enum QrErrorCorrection: string
{
    case Low = 'L';
    case Medium = 'M';
    case Quartile = 'Q';
    case High = 'H';

    public function toEndroid(): ErrorCorrectionLevel
    {
        return match ($this) {
            self::Low => ErrorCorrectionLevel::Low,
            self::Medium => ErrorCorrectionLevel::Medium,
            self::Quartile => ErrorCorrectionLevel::Quartile,
            self::High => ErrorCorrectionLevel::High,
        };
    }
}
