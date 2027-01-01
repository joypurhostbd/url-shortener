<?php

declare(strict_types=1);

namespace Modules\Appearance\Enums;

enum ColorScheme: string
{
    case Default = 'default';
    case Light = 'light';
    case Dark = 'dark';

    public function label(): string
    {
        return match ($this) {
            self::Default => 'System Default',
            self::Light => 'Light',
            self::Dark => 'Dark',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
