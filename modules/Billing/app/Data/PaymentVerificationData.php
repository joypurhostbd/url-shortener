<?php

declare(strict_types=1);

namespace Modules\Billing\Data;

final readonly class PaymentVerificationData
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public bool $succeeded,
        public ?string $gatewayReference,
        public int $verifiedAmountMinor,
        public string $verifiedCurrency,
        public ?string $failureReason = null,
        public array $rawPayload = [],
    ) {}
}
