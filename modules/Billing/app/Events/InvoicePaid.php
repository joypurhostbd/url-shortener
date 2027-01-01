<?php

declare(strict_types=1);

namespace Modules\Billing\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class InvoicePaid
{
    use Dispatchable;

    public function __construct(
        public readonly int $invoiceId,
        public readonly string $invoiceNumber,
        public readonly int $userId,
        public readonly int $totalMinor,
        public readonly string $currency,
    ) {}
}
