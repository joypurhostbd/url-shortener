<?php

declare(strict_types=1);

namespace Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class BankTransferSubmitted
{
    use Dispatchable;

    public function __construct(
        public readonly int $transactionId,
        public readonly int $invoiceId,
        public readonly int $userId,
    ) {}
}
