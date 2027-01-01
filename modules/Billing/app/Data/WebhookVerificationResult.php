<?php

declare(strict_types=1);

namespace Modules\Billing\Data;

final readonly class WebhookVerificationResult
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public bool $valid,
        public ?string $eventId = null,
        public ?string $eventType = null,
        public ?string $gatewayReference = null,
        public ?int $amountMinor = null,
        public ?string $currency = null,
        public bool $isPaymentCompleted = false,
        public ?string $failureReason = null,
        public array $payload = [],
    ) {}
}
