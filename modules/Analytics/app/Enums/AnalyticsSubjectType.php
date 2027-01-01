<?php

declare(strict_types=1);

namespace Modules\Analytics\Enums;

enum AnalyticsSubjectType: string
{
    case Link = 'link';
    case QrCode = 'qr';
    case BioPage = 'bio';
    case Campaign = 'campaign';

    public function label(): string
    {
        return match ($this) {
            self::Link => 'Short Link',
            self::QrCode => 'QR Code',
            self::BioPage => 'Bio Page',
            self::Campaign => 'Campaign',
        };
    }
}
