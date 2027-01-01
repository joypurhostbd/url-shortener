<?php

declare(strict_types=1);

namespace Modules\Billing\Contracts;

use Illuminate\Http\Request;
use Modules\Billing\Data\CheckoutRequestData;
use Modules\Billing\Data\CheckoutSessionData;
use Modules\Billing\Data\PaymentVerificationData;
use Modules\Billing\Data\WebhookVerificationResult;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Models\PaymentTransaction;

interface PaymentGateway
{
    public function driver(): PaymentGatewayDriver;

    public function isEnabled(): bool;

    public function initiateCheckout(CheckoutRequestData $request): CheckoutSessionData;

    /**
     * @param  array<string, mixed>  $callbackPayload
     */
    public function captureOrVerify(PaymentTransaction $transaction, array $callbackPayload): PaymentVerificationData;

    public function verifyWebhookSignature(Request $request): WebhookVerificationResult;
}
