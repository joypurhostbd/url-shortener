<?php

declare(strict_types=1);

namespace Modules\Moderation\Enums;

enum BlacklistRuleType: string
{
    case Domain = 'domain';
    case Tld = 'tld';
    case Keyword = 'keyword';
    case Regex = 'regex';

    public function label(): string
    {
        return match ($this) {
            self::Domain => 'Domain (incl. subdomains)',
            self::Tld => 'Top-Level Domain (TLD)',
            self::Keyword => 'Keyword',
            self::Regex => 'Regular Expression',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Domain => 'danger',
            self::Tld => 'warning',
            self::Keyword => 'info',
            self::Regex => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
