<?php

declare(strict_types=1);

namespace Modules\Billing\Actions;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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

        // Atomic idempotency guard via unique (gateway, event_id)
        try {
            $record = BillingWebhookEvent::query()->create([
                'gateway' => $driver->value,
                'event_id' => $verification->eventId,
                'event_type' => $verification->eventType,
                'status' => 'received',
                'payload' => $verification->payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            return [
                'http_status' => 200,
                'status' => 'duplicate',
                'message' => 'Webhook event already processed.',
            ];
        }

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

        if ($verification->amountMinor === null || $verification->currency === null) {
            $record->update([
                'status' => 'failed',
                'error_message' => 'Webhook payload missing verified payment amount or currency.',
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 422,
                'status' => 'failed',
                'message' => 'Webhook payload missing verified payment amount or currency.',
            ];
        }

        try {
            DB::transaction(function () use ($transaction, $verification, $record): void {
                $this->completePayment->execute(
                    transactionId: $transaction->id,
                    verifiedAmountMinor: (int) $verification->amountMinor,
                    verifiedCurrency: (string) $verification->currency,
                    gatewayReference: $verification->gatewayReference,
                    extraPayload: ['webhook_event_id' => $verification->eventId],
                );

                $record->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                ]);
            });
        } catch (\Throwable $exception) {
            Log::warning('Billing webhook processing failed', [
                'gateway' => $driver->value,
                'event_id' => $verification->eventId,
                'transaction_id' => $transaction->id,
                'error' => $exception->getMessage(),
            ]);

            $record->update([
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'processed_at' => now(),
            ]);

            return [
                'http_status' => 422,
                'status' => 'failed',
                'message' => 'Webhook processing failed.',
            ];
        }

        return [
            'http_status' => 200,
            'status' => 'processed',
            'message' => 'Payment completed and subscription activated.',
        ];
    }
}
