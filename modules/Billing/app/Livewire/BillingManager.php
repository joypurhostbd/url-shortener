<?php

declare(strict_types=1);

namespace Modules\Billing\Livewire;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Livewire\Component;
use Livewire\Features\SupportRedirects\Redirector;
use Livewire\WithFileUploads;
use Modules\Billing\Actions\CancelSubscriptionAction;
use Modules\Billing\Actions\StartCheckoutAction;
use Modules\Billing\Contracts\EntitlementChecker;
use Modules\Billing\Enums\BillingCycle;
use Modules\Billing\Enums\PaymentGatewayDriver;
use Modules\Billing\Enums\PlanQuota;
use Modules\Billing\Enums\SubscriptionStatus;
use Modules\Billing\Models\Invoice;
use Modules\Billing\Models\Plan;
use Modules\Billing\Models\Subscription;
use Modules\Billing\Services\BankTransferGateway;
use Modules\Billing\Services\PaymentGatewayManager;

class BillingManager extends Component
{
    use WithFileUploads;

    public string $selected_plan_slug = '';

    public string $billing_cycle = 'monthly';

    public string $gateway = 'bank_transfer';

    public string $bank_reference = '';

    /** @var mixed */
    public $receipt = null;

    public ?string $flashMessage = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $requestedPlan = (string) request()->query('plan', '');
        $requestedCycle = (string) request()->query('cycle', 'monthly');

        if (in_array($requestedCycle, ['monthly', 'yearly'], true)) {
            $this->billing_cycle = $requestedCycle;
        }

        if ($requestedPlan !== '') {
            $this->selected_plan_slug = $requestedPlan;
        } else {
            $featured = Plan::query()
                ->where('is_active', true)
                ->where('price_monthly_minor', '>', 0)
                ->orderByDesc('is_featured')
                ->orderBy('sort_order')
                ->first();

            if ($featured instanceof Plan) {
                $this->selected_plan_slug = $featured->slug;
            }
        }
    }

    public function startCheckout(StartCheckoutAction $checkout): RedirectResponse|Redirector|null
    {
        $this->flashMessage = null;
        $this->errorMessage = null;

        $user = $this->authenticatedUser();

        $maxKb = (int) config('billing.receipt_max_kb', 5120);
        $this->validate([
            'selected_plan_slug' => ['required', 'string', 'exists:plans,slug'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'gateway' => ['required', 'in:paypal,bkash,bank_transfer'],
            'bank_reference' => ['nullable', 'string', 'max:191'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', "max:{$maxKb}"],
        ]);

        $plan = Plan::query()->where('slug', $this->selected_plan_slug)->where('is_active', true)->firstOrFail();
        $cycle = BillingCycle::from($this->billing_cycle);
        $driver = PaymentGatewayDriver::from($this->gateway);

        $receiptPath = null;
        if ($driver === PaymentGatewayDriver::BankTransfer && is_object($this->receipt) && method_exists($this->receipt, 'store')) {
            $disk = (string) config('billing.receipt_disk', 'local');
            $stored = $this->receipt->store('billing-receipts', $disk);
            if (is_string($stored)) {
                $receiptPath = $stored;
            }
        }

        $result = $checkout->execute(
            user: $user,
            plan: $plan,
            cycle: $cycle,
            driver: $driver,
            bankReference: $this->bank_reference !== '' ? $this->bank_reference : null,
            receiptPath: $receiptPath,
        );

        if ($result['session']->redirectUrl !== null) {
            return redirect()->away($result['session']->redirectUrl);
        }

        $this->reset(['bank_reference', 'receipt']);
        $this->flashMessage = "Invoice {$result['invoice']->invoice_number} submitted for Bank Transfer review. Your subscription will activate once verified by an administrator.";

        return null;
    }

    public function cancelSubscription(string $publicId, CancelSubscriptionAction $canceler): void
    {
        $user = $this->authenticatedUser();

        $subscription = Subscription::query()
            ->where('public_id', $publicId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $canceler->execute($user, $subscription);
        $this->flashMessage = 'Subscription has been canceled.';
    }

    public function render(
        EntitlementChecker $entitlements,
        PaymentGatewayManager $gateways,
        BankTransferGateway $bankTransfer,
    ): View {
        $user = $this->authenticatedUser();

        $activePlan = $entitlements->activePlanFor($user->id);
        $activeSubscription = Subscription::query()
            ->with('plan')
            ->where('user_id', $user->id)
            ->whereIn('status', [SubscriptionStatus::Active->value, SubscriptionStatus::Trialing->value])
            ->latest('id')
            ->first();

        $plans = Plan::query()
            ->where('is_active', true)
            ->where('price_monthly_minor', '>', 0)
            ->orderBy('sort_order')
            ->get();

        $invoices = Invoice::query()
            ->with('plan')
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(25)
            ->get();

        return view('billing::livewire.billing-manager', [
            'activePlan' => $activePlan,
            'activeSubscription' => $activeSubscription,
            'plans' => $plans,
            'invoices' => $invoices,
            'enabledGateways' => $gateways->enabledGateways(),
            'bankInstructions' => $bankTransfer->instructions(),
            'quotas' => PlanQuota::cases(),
        ]);
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}
