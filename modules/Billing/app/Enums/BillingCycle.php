<?php

declare(strict_types=1);

namespace Modules\Billing\Enums;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Yearly = 'yearly';
    case Lifetime = 'lifetime';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::Yearly => 'Yearly',
            self::Lifetime => 'Lifetime',
        };
    }

    public function durationMonths(): ?int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Yearly => 12,
            self::Lifetime => null,
        };
    }
}
