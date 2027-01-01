<?php

declare(strict_types=1);

namespace Modules\Link\Enums;

enum RedirectType: int
{
    case Permanent = 301;
    case Temporary = 302;

    public function label(): string
    {
        return match ($this) {
            self::Permanent => '301 Permanent',
            self::Temporary => '302 Temporary',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return [
            self::Temporary->value => self::Temporary->label(),
            self::Permanent->value => self::Permanent->label(),
        ];
    }
}
