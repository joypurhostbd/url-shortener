<?php

declare(strict_types=1);

namespace Modules\Billing\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case PendingVerification = 'pending_verification';
    case Paid = 'paid';
    case Failed = 'failed';
    case Void = 'void';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Pending => 'Pending Payment',
            self::PendingVerification => 'Pending Verification',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Void => 'Void',
            self::Refunded => 'Refunded',
        };
    }
}
