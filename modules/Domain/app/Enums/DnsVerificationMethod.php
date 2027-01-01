<?php

declare(strict_types=1);

namespace Modules\Domain\Enums;

enum DnsVerificationMethod: string
{
    case Txt = 'txt';
    case Cname = 'cname';

    public function label(): string
    {
        return match ($this) {
            self::Txt => 'TXT Record',
            self::Cname => 'CNAME Record',
        };
    }
}
