<?php

declare(strict_types=1);

namespace Modules\Billing\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Billing\Actions\CompletePaymentAction;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Models\PaymentTransaction;
use Modules\Billing\Services\PaymentGatewayManager;

final class PaymentCallbackController extends Controller
{
    public function __invoke(
        string $gateway,
        Request $request,
        PaymentGatewayManager $gateways,
        CompletePaymentAction $completePayment,
    ): RedirectResponse {
        $driver = PaymentGatewayDriver::tryFrom($gateway);
        abort_if($driver === null, 404);

        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $txPublicId = (string) $request->query('transaction', '');
        $transaction = PaymentTransaction::query()
            ->where('public_id', $txPublicId)
            ->where('user_id', $user->id)
            ->where('gateway', $driver->value)
            ->firstOrFail();

        if ($transaction->status === PaymentStatus::Succeeded) {
            return redirect()
                ->route('billing.index')
                ->with('billing_success', 'Payment completed and your subscription is now active!');
        }

        $verification = $gateways->driver($driver)->captureOrVerify($transaction, $request->query());

        if (! $verification->succeeded) {
            PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->where('status', '!=', PaymentStatus::Succeeded->value)
                ->update([
                    'status' => PaymentStatus::Failed->value,
                    'rejected_reason' => $verification->failureReason,
                ]);

            return redirect()
                ->route('billing.index')
                ->with('billing_error', $verification->failureReason ?? 'Payment verification failed.');
        }

        $completePayment->execute(
            transactionId: $transaction->id,
            verifiedAmountMinor: $verification->verifiedAmountMinor,
            verifiedCurrency: $verification->verifiedCurrency,
            gatewayReference: $verification->gatewayReference,
            extraPayload: $verification->rawPayload,
        );

        return redirect()
            ->route('billing.index')
            ->with('billing_success', 'Payment completed and your subscription is now active!');
    }
}
