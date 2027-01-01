<?php

declare(strict_types=1);

namespace Modules\Domain\Enums;

enum DomainStatus: string
{
    case Active = 'active';
    case PendingVerification = 'pending_verification';
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::PendingVerification => 'Pending Verification',
            self::Disabled => 'Disabled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::PendingVerification => 'warning',
            self::Disabled => 'danger',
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
