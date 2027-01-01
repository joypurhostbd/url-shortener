<?php

declare(strict_types=1);

namespace Modules\Billing\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Models\PaymentTransaction;
use Modules\Billing\Models\Subscription;

final class ApproveBankTransferAction
{
    public function __construct(
        private readonly CompletePaymentAction $completePayment,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function execute(User $admin, PaymentTransaction $transaction): Subscription
    {
        if (! $admin->hasAnyRole(RoleName::adminPanelRoles())) {
            throw new AuthorizationException('Only administrators may approve bank transfer payments.');
        }

        if ($transaction->gateway !== PaymentGatewayDriver::BankTransfer) {
            throw ValidationException::withMessages(['gateway' => 'Only bank transfer transactions can be manually approved.']);
        }

        if ($transaction->status !== PaymentStatus::PendingApproval) {
            throw ValidationException::withMessages(['status' => 'This transaction is not awaiting approval.']);
        }

        return $this->completePayment->execute(
            transactionId: $transaction->id,
            verifiedAmountMinor: $transaction->amount_minor,
            verifiedCurrency: $transaction->currency,
            gatewayReference: $transaction->gateway_reference,
            approvedByUserId: $admin->id,
            extraPayload: ['manual_approval' => true, 'approved_by' => $admin->email],
        );
    }
}
