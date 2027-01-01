<?php

declare(strict_types=1);

namespace Modules\Billing\Data;

use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\PaymentGatewayDriver;

final readonly class CheckoutRequestData
{
    public function __construct(
        public int $invoiceId,
        public string $invoicePublicId,
        public string $invoiceNumber,
        public int $transactionId,
        public string $transactionPublicId,
        public string $idempotencyKey,
        public int $userId,
        public string $buyerEmail,
        public string $buyerName,
        public string $planName,
        public BillingCycle $billingCycle,
        public PaymentGatewayDriver $gateway,
        public MoneyData $amount,
        public string $returnUrl,
        public string $cancelUrl,
        public ?string $bankReference = null,
        public ?string $receiptPath = null,
    ) {}
}
