<?php

declare(strict_types=1);

namespace Modules\Billing\Enums;

enum PaymentStatus: string
{
    case Initiated = 'initiated';
    case PendingApproval = 'pending_approval';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Initiated => 'Initiated',
            self::PendingApproval => 'Pending Admin Approval',
            self::Succeeded => 'Succeeded',
            self::Failed => 'Failed',
            self::Refunded => 'Refunded',
        };
    }
}
