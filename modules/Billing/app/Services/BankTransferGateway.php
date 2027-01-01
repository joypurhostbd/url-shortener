<?php

declare(strict_types=1);

namespace Modules\Billing\Services;

use Illuminate\Http\Request;
use Modules\Billing\Contracts\PaymentGateway;
use Modules\Billing\Data\CheckoutRequestData;
use Modules\Billing\Data\CheckoutSessionData;
use Modules\Billing\Data\PaymentVerificationData;
use Modules\Billing\Data\WebhookVerificationResult;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Models\PaymentTransaction;
use Modules\Core\Contracts\SettingsRepository;

final class BankTransferGateway implements PaymentGateway
{
    public function __construct(
        private readonly SettingsRepository $settings,
    ) {}

    public function driver(): PaymentGatewayDriver
    {
        return PaymentGatewayDriver::BankTransfer;
    }

    public function isEnabled(): bool
    {
        return (bool) $this->settings->get('billing.bank_transfer_enabled', config('billing.bank_transfer.enabled', true));
    }

    public function instructions(): string
    {
        return (string) $this->settings->get(
            'billing.bank_transfer_instructions',
            config('billing.bank_transfer.instructions', ''),
        );
    }

    public function initiateCheckout(CheckoutRequestData $request): CheckoutSessionData
    {
        return new CheckoutSessionData(
            status: PaymentStatus::PendingApproval,
            redirectUrl: null,
            gatewayReference: 'BANK-'.$request->invoiceNumber,
            instructions: $this->instructions(),
            payload: [
                'bank_reference' => $request->bankReference,
                'has_receipt' => $request->receiptPath !== null,
            ],
        );
    }

    public function captureOrVerify(PaymentTransaction $transaction, array $callbackPayload): PaymentVerificationData
    {
        return new PaymentVerificationData(
            succeeded: false,
            gatewayReference: $transaction->gateway_reference,
            verifiedAmountMinor: 0,
            verifiedCurrency: $transaction->currency,
            failureReason: 'Bank transfers require manual administrator approval.',
        );
    }

    public function verifyWebhookSignature(Request $request): WebhookVerificationResult
    {
        return new WebhookVerificationResult(
            valid: false,
            failureReason: 'Bank Transfer does not support automated webhooks.',
        );
    }
}
