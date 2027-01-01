<?php

declare(strict_types=1);

namespace Modules\Billing\Filament\Resources\PaymentTransactions\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Billing\Filament\Resources\PaymentTransactions\PaymentTransactionResource;

class ListPaymentTransactions extends ListRecords
{
    protected static string $resource = PaymentTransactionResource::class;
}
