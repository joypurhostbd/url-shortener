<?php

use App\Enums\RoleName;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Modules\Billing\Actions\ApproveBankTransferAction;
use Modules\Billing\Actions\RejectBankTransferAction;
use Modules\Billing\Actions\StartCheckoutAction;
use Modules\Billing\Database\Seeders\BillingPlanSeeder;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\InvoiceStatus;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PaymentStatus;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;

beforeEach(function (): void {
    $this->seed(RolesSeeder::class);
    $this->seed(BillingPlanSeeder::class);
});

it('handles bank transfer submission, admin approval/rejection audit trail, and invoice/receipt access control', function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('billing-receipts/demo.pdf', '%PDF-1.4 demo');

    $customer = User::factory()->create();
    $customer->assignRole(RoleName::User->value);

    $outsider = User::factory()->create();
    $outsider->assignRole(RoleName::User->value);

    $admin = User::factory()->create();
    $admin->assignRole(RoleName::SuperAdmin->value);

    $proPlan = Plan::query()->where('slug', 'pro')->firstOrFail();

    $result = app(StartCheckoutAction::class)->execute(
        user: $customer,
        plan: $proPlan,
        cycle: BillingCycle::Yearly,
        driver: PaymentGatewayDriver::BankTransfer,
        bankReference: 'DBBL-2027-7712',
        receiptPath: 'billing-receipts/demo.pdf',
    );

    $invoice = $result['invoice'];
    $tx = $result['transaction'];

    expect($invoice->status)->toBe(InvoiceStatus::PendingVerification)
        ->and($tx->status)->toBe(PaymentStatus::PendingApproval)
        ->and(Subscription::query()->where('user_id', $customer->id)->count())->toBe(0);

    // Non-admin cannot approve
    expect(fn () => app(ApproveBankTransferAction::class)->execute($outsider, $tx))
        ->toThrow(AuthorizationException::class);

    // Admin approves -> subscription activated + invoice paid + audit columns set
    $subscription = app(ApproveBankTransferAction::class)->execute($admin, $tx);
    expect($subscription->plan_id)->toBe($proPlan->id)
        ->and($invoice->refresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($tx->refresh()->status)->toBe(PaymentStatus::Succeeded)
        ->and($tx->approved_by_user_id)->toBe($admin->id)
        ->and($tx->approved_at)->not->toBeNull();

    // Invoice & receipt isolation: owner and admin allowed, outsider 403
    $this->actingAs($customer)->get(route('billing.invoices.show', ['publicId' => $invoice->public_id]))
        ->assertOk()
        ->assertSee($invoice->invoice_number);
    $this->actingAs($admin)->get(route('billing.invoices.show', ['publicId' => $invoice->public_id]))->assertOk();
    $this->actingAs($outsider)->get(route('billing.invoices.show', ['publicId' => $invoice->public_id]))->assertForbidden();

    $this->actingAs($customer)->get(route('billing.receipts.download', ['publicId' => $tx->public_id]))->assertOk();
    $this->actingAs($outsider)->get(route('billing.receipts.download', ['publicId' => $tx->public_id]))->assertForbidden();

    // Second transfer rejected by admin records reason and marks invoice Failed
    $second = app(StartCheckoutAction::class)->execute(
        user: $customer,
        plan: $proPlan,
        cycle: BillingCycle::Monthly,
        driver: PaymentGatewayDriver::BankTransfer,
        bankReference: 'FAKE-REF-000',
    );
    $rejected = app(RejectBankTransferAction::class)->execute($admin, $second['transaction'], 'Reference not found in bank statement.');
    expect($rejected->status)->toBe(PaymentStatus::Failed)
        ->and($rejected->rejected_reason)->toBe('Reference not found in bank statement.')
        ->and($second['invoice']->refresh()->status)->toBe(InvoiceStatus::Failed);

    // Public pricing & authenticated billing pages render 200
    $this->get('/pricing')->assertOk()->assertSee('Pro Growth')->assertSee('Business Unlimited');
    $this->actingAs($customer)->get('/billing')->assertOk()->assertSee('Billing & Subscription Plans');
});
