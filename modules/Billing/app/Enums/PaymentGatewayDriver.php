<?php

declare(strict_types=1);

namespace Modules\Billing\Enums;

enum PaymentGatewayDriver: string
{
    case PayPal = 'paypal';
    case Bkash = 'bkash';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::PayPal => 'PayPal',
            self::Bkash => 'bKash (Tokenized)',
            self::BankTransfer => 'Bank Transfer',
        };
    }
}
