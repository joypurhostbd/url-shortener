<?php

declare(strict_types=1);

namespace Modules\QrCode\Enums;

enum QrType: string
{
    case Url = 'url';
    case Text = 'text';
    case Email = 'email';
    case Sms = 'sms';
    case Phone = 'phone';
    case Wifi = 'wifi';
    case VCard = 'vcard';
    case Geo = 'geo';
    case Event = 'event';

    public function label(): string
    {
        return match ($this) {
            self::Url => 'Website URL',
            self::Text => 'Plain Text',
            self::Email => 'Email',
            self::Sms => 'SMS Message',
            self::Phone => 'Phone Call',
            self::Wifi => 'Wi-Fi Network',
            self::VCard => 'vCard Contact',
            self::Geo => 'GPS Location',
            self::Event => 'Calendar Event',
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
