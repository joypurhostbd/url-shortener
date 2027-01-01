<?php

declare(strict_types=1);

namespace Modules\Billing\Actions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Models\BillingWebhookEvent;
use Modules\Billing\Models\PaymentTransaction;
use Modules\Billing\Services\PaymentGatewayManager;

final class ProcessWebhookAction
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly CompletePaymentAction $completePayment,
    ) {}

    /**
     * @return array{http_status: int, status: string, message: string}
     */
    public function execute(PaymentGatewayDriver $driver, Request $request): array
    {
        $gateway = $this->gateways->driver($driver);
        $verification = $gateway->verifyWebhookSignature($request);

        if (! $verification->valid || $verification->eventId === null) {
            return [
                'http_status' => 401,
                'status' => 'rejected',
                'message' => $verification->failureReason ?? 'Webhook signature verification failed.',
            ];
        }

        // Idempotency guard via unique (gateway, event_id)
        $alreadyExists = BillingWebhookEvent::query()
            ->where('gateway', $driver->value)
            ->where('event_id', $verification->eventId)
            ->exists();

        if ($alreadyExists) {
            return [
                'http_status' => 200,
                'status' => 'duplicate',
                'message' => 'Webhook event already processed.',
            ];
        }

        $record = BillingWebhookEvent::query()->create([
            'gateway' => $driver->value,
            'event_id' => $verification->eventId,
            'event_type' => $verification->eventType,
            'status' => 'received',
            'payload' => $verification->payload,
        ]);

        if (! $verification->isPaymentCompleted || $verification->gatewayReference === null) {
            $record->update([
                'status' => 'ignored',
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 200,
                'status' => 'ignored',
                'message' => 'Non-completion event acknowledged.',
            ];
        }

        $transaction = PaymentTransaction::query()
            ->where('gateway', $driver->value)
            ->where('gateway_reference', $verification->gatewayReference)
            ->first();

        if (! $transaction instanceof PaymentTransaction) {
            $record->update([
                'status' => 'ignored',
                'error_message' => 'No matching payment transaction found for gateway reference.',
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 200,
                'status' => 'ignored',
                'message' => 'Transaction not found; event logged.',
            ];
        }

        try {
            DB::transaction(function () use ($transaction, $verification, $record): void {
                $amountMinor = $verification->amountMinor ?? $transaction->amount_minor;
                $currency = $verification->currency ?? $transaction->currency;

                $this->completePayment->execute(
                    transactionId: $transaction->id,
                    verifiedAmountMinor: $amountMinor,
                    verifiedCurrency: $currency,
                    gatewayReference: $verification->gatewayReference,
                    extraPayload: ['webhook_event_id' => $verification->eventId],
                );

                $record->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            $record->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 422,
                'status' => 'failed',
                'message' => $exception->getMessage(),
            ];
        }

        return [
            'http_status' => 200,
            'status' => 'processed',
            'message' => 'Payment completed and subscription activated.',
        ];
    }
}
