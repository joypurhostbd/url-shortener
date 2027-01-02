<?php

declare(strict_types=1);

namespace Modules\Billing\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Data\CheckoutRequestData;
use Modules\Billing\Data\CheckoutSessionData;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\InvoiceStatus;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Events\BankTransferSubmitted;
use Modules\Billing\Models\Invoice;
use Modules\Billing\Models\PaymentTransaction;
use Modules\Billing\Models\Plan;
use Modules\Billing\Services\InvoiceNumberGenerator;
use Modules\Billing\Services\PaymentGatewayManager;
use Modules\Core\Contracts\FeatureManager;
use Modules\Core\Contracts\SettingsRepository;
use Modules\Core\Enums\Feature;

final class StartCheckoutAction
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly SettingsRepository $settings,
        private readonly PaymentGatewayManager $gateways,
        private readonly InvoiceNumberGenerator $invoiceNumbers,
    ) {}

    /**
     * @return array{invoice: Invoice, transaction: PaymentTransaction, session: CheckoutSessionData}
     */
    public function execute(
        User $user,
        Plan $plan,
        BillingCycle $cycle,
        PaymentGatewayDriver $driver,
        ?int $workspaceId = null,
        ?string $bankReference = null,
        ?string $receiptPath = null,
    ): array {
        if (! $this->features->enabled(Feature::SaasBilling)) {
            throw ValidationException::withMessages(['plan' => 'SaaS billing is currently disabled.']);
        }

        if (! $plan->is_active) {
            throw ValidationException::withMessages(['plan' => 'The selected plan is not currently available.']);
        }

        $gateway = $this->gateways->driver($driver);
        if (! $gateway->isEnabled()) {
            throw ValidationException::withMessages([
                'gateway' => "{$driver->label()} is not currently enabled.",
            ]);
        }

        if ($driver === PaymentGatewayDriver::BankTransfer && trim((string) $bankReference) === '') {
            throw ValidationException::withMessages([
                'bank_reference' => 'Please enter your bank transfer reference or transaction ID.',
            ]);
        }

        $subtotal = $plan->priceFor($cycle, $driver);
        if ($subtotal->minorUnits <= 0) {
            throw ValidationException::withMessages([
                'plan' => 'This plan is free and does not require payment checkout.',
            ]);
        }

        $taxBps = max(0, (int) $this->settings->get('billing.tax_bps', config('billing.tax_bps', 0)));
        $tax = $subtotal->percentageBps($taxBps);
        $total = $subtotal->add($tax);

        [$invoice, $transaction] = $this->invoiceNumbers->withSequenceLock(fn (): array => DB::transaction(function () use (
            $user,
            $plan,
            $cycle,
            $driver,
            $workspaceId,
            $subtotal,
            $tax,
            $total,
            $taxBps,
            $bankReference,
            $receiptPath,
        ): array {
            $invoiceNumber = $this->invoiceNumbers->next();

            $invoice = Invoice::query()->create([
                'invoice_number' => $invoiceNumber,
                'user_id' => $user->id,
                'workspace_id' => $workspaceId,
                'plan_id' => $plan->id,
                'billing_cycle' => $cycle,
                'currency' => $total->currency,
                'subtotal_minor' => $subtotal->minorUnits,
                'tax_minor' => $tax->minorUnits,
                'total_minor' => $total->minorUnits,
                'status' => $driver === PaymentGatewayDriver::BankTransfer
                    ? InvoiceStatus::PendingVerification
                    : InvoiceStatus::Pending,
                'gateway' => $driver,
                'due_at' => now()->addDays(7),
                'billing_snapshot' => [
                    'plan_name' => $plan->name,
                    'plan_slug' => $plan->slug,
                    'billing_cycle' => $cycle->value,
                    'buyer_name' => $user->name,
                    'buyer_email' => $user->email,
                    'tax_bps' => $taxBps,
                    'issued_at' => now()->toIso8601String(),
                ],
            ]);

            $transaction = PaymentTransaction::query()->create([
                'invoice_id' => $invoice->id,
                'user_id' => $user->id,
                'gateway' => $driver,
                'status' => $driver === PaymentGatewayDriver::BankTransfer
                    ? PaymentStatus::PendingApproval
                    : PaymentStatus::Initiated,
                'currency' => $total->currency,
                'amount_minor' => $total->minorUnits,
                'idempotency_key' => (string) Str::ulid(),
                'bank_reference' => $bankReference !== null && trim($bankReference) !== '' ? trim($bankReference) : null,
                'receipt_path' => $receiptPath,
            ]);

            return [$invoice, $transaction];
        }));

        $returnUrl = route('billing.callback', [
            'gateway' => $driver->value,
            'transaction' => $transaction->public_id,
        ]);
        $cancelUrl = route('billing.index', ['cancelled' => $invoice->public_id]);

        $session = $gateway->initiateCheckout(new CheckoutRequestData(
            invoiceId: $invoice->id,
            invoicePublicId: $invoice->public_id,
            invoiceNumber: $invoice->invoice_number,
            transactionId: $transaction->id,
            transactionPublicId: $transaction->public_id,
            idempotencyKey: $transaction->idempotency_key,
            userId: $user->id,
            buyerEmail: $user->email,
            buyerName: $user->name,
            planName: $plan->name,
            billingCycle: $cycle,
            gateway: $driver,
            amount: $total,
            returnUrl: $returnUrl,
            cancelUrl: $cancelUrl,
            bankReference: $transaction->bank_reference,
            receiptPath: $transaction->receipt_path,
        ));

        $transaction->update([
            'status' => $session->status,
            'gateway_reference' => $session->gatewayReference,
            'gateway_payload' => $session->payload,
        ]);

        if ($driver === PaymentGatewayDriver::BankTransfer) {
            BankTransferSubmitted::dispatch($transaction->id, $invoice->id, $user->id);
        }

        return [
            'invoice' => $invoice->refresh(),
            'transaction' => $transaction->refresh(),
            'session' => $session,
        ];
    }
}
