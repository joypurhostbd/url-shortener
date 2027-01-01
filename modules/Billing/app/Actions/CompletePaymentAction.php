<?php

declare(strict_types=1);

namespace Modules\Billing\Actions;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Billing\Enums\InvoiceStatus;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Events\InvoicePaid;
use Modules\Billing\Events\SubscriptionActivated;
use Modules\Billing\Models\Invoice;
use Modules\Billing\Models\PaymentTransaction;
use Modules\Billing\Models\Subscription;

final class CompletePaymentAction
{
    /**
     * Atomically and idempotently finalize a verified payment, mark the invoice paid,
     * and activate or extend the user's subscription.
     *
     * @param  array<string, mixed>  $extraPayload
     */
    public function execute(
        int $transactionId,
        int $verifiedAmountMinor,
        string $verifiedCurrency,
        ?string $gatewayReference = null,
        ?int $approvedByUserId = null,
        array $extraPayload = [],
    ): Subscription {
        $subscription = DB::transaction(static function () use (
            $transactionId,
            $verifiedAmountMinor,
            $verifiedCurrency,
            $gatewayReference,
            $approvedByUserId,
            $extraPayload,
        ): Subscription {
            /** @var PaymentTransaction $transaction */
            $transaction = PaymentTransaction::query()
                ->whereKey($transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Invoice $invoice */
            $invoice = Invoice::query()
                ->whereKey($transaction->invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Idempotent return when already finalized
            if ($transaction->status === PaymentStatus::Succeeded && $invoice->subscription_id !== null) {
                return Subscription::query()->whereKey($invoice->subscription_id)->firstOrFail();
            }

            if (
                $verifiedAmountMinor !== $transaction->amount_minor
                || strtoupper($verifiedCurrency) !== strtoupper($transaction->currency)
            ) {
                throw new InvalidArgumentException(
                    "Verified payment amount ({$verifiedAmountMinor} {$verifiedCurrency}) does not match expected transaction ({$transaction->amount_minor} {$transaction->currency}).",
                );
            }

            $mergedPayload = array_merge($transaction->gateway_payload ?? [], $extraPayload);

            $txUpdate = [
                'status' => PaymentStatus::Succeeded,
                'gateway_payload' => $mergedPayload,
            ];

            if ($gatewayReference !== null && $gatewayReference !== '') {
                $txUpdate['gateway_reference'] = $gatewayReference;
            }

            if ($approvedByUserId !== null) {
                $txUpdate['approved_by_user_id'] = $approvedByUserId;
                $txUpdate['approved_at'] = now();
                $txUpdate['rejected_reason'] = null;
            }

            $transaction->update($txUpdate);

            // Supersede any existing active subscriptions for the same user/workspace
            Subscription::query()
                ->where('user_id', $invoice->user_id)
                ->when(
                    $invoice->workspace_id !== null,
                    static fn ($q) => $q->where('workspace_id', $invoice->workspace_id),
                    static fn ($q) => $q->whereNull('workspace_id'),
                )
                ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Trialing->value])
                ->update([
                    'status' => SubscriptionStatus::Expired,
                ]);

            $startsAt = now();
            $months = $invoice->billing_cycle->durationMonths();
            $endsAt = $months !== null ? $startsAt->copy()->addMonths($months) : null;

            $subscription = Subscription::query()->create([
                'user_id' => $invoice->user_id,
                'workspace_id' => $invoice->workspace_id,
                'plan_id' => $invoice->plan_id,
                'billing_cycle' => $invoice->billing_cycle,
                'status' => SubscriptionStatus::Active,
                'gateway' => $invoice->gateway->value,
                'gateway_subscription_id' => $transaction->gateway_reference,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'auto_renew' => false,
            ]);

            $invoice->update([
                'subscription_id' => $subscription->id,
                'status' => InvoiceStatus::Paid,
                'paid_at' => now(),
            ]);

            DB::afterCommit(static function () use ($invoice, $subscription): void {
                InvoicePaid::dispatch(
                    $invoice->id,
                    $invoice->invoice_number,
                    $invoice->user_id,
                    $invoice->total_minor,
                    $invoice->currency,
                );
                SubscriptionActivated::dispatch(
                    $subscription->id,
                    $subscription->user_id,
                    $subscription->plan_id,
                );
            });

            return $subscription;
        });

        return $subscription;
    }
}
