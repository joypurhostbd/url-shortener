<?php

declare(strict_types=1);

namespace Modules\Billing\Actions;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Billing\Enums\InvoiceStatus;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Models\Invoice;
use Modules\Billing\Models\PaymentTransaction;

final class RejectBankTransferAction
{
    /**
     * @throws AuthorizationException
     */
    public function execute(User $admin, PaymentTransaction $transaction, string $reason): PaymentTransaction
    {
        if (! $admin->hasAnyRole(RoleName::adminPanelRoles())) {
            throw new AuthorizationException('Only administrators may reject bank transfer payments.');
        }

        if ($transaction->gateway !== PaymentGatewayDriver::BankTransfer) {
            throw ValidationException::withMessages(['gateway' => 'Only bank transfer transactions can be manually rejected.']);
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw ValidationException::withMessages(['reason' => 'A rejection reason is required.']);
        }

        return DB::transaction(static function () use ($admin, $transaction, $trimmedReason): PaymentTransaction {
            /** @var PaymentTransaction $locked */
            $locked = PaymentTransaction::query()
                ->whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== PaymentStatus::PendingApproval) {
                throw ValidationException::withMessages(['status' => 'This transaction is no longer awaiting approval.']);
            }

            $locked->update([
                'status' => PaymentStatus::Failed,
                'approved_by_user_id' => $admin->id,
                'approved_at' => now(),
                'rejected_reason' => $trimmedReason,
            ]);

            Invoice::query()
                ->whereKey($locked->invoice_id)
                ->update([
                    'status' => InvoiceStatus::Failed,
                    'notes' => "Bank transfer rejected: {$trimmedReason}",
                ]);

            return $locked->refresh();
        });
    }
}
