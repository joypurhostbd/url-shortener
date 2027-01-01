<?php

declare(strict_types=1);

namespace Modules\Billing\Data;

use Modules\Billing\Enums\PaymentStatus;

final readonly class CheckoutSessionData
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public PaymentStatus $status,
        public ?string $redirectUrl = null,
        public ?string $gatewayReference = null,
        public ?string $instructions = null,
        public array $payload = [],
    ) {}
}
