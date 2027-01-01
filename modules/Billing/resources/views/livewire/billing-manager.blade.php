<div class="space-y-6">
    @if (session('billing_success') || $flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ session('billing_success') ?? $flashMessage }}
        </div>
    @endif

    @if (session('billing_error') || $errorMessage)
        <div class="rounded-xl border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/50 px-4 py-3 text-sm text-rose-800 dark:text-rose-200">
            {{ session('billing_error') ?? $errorMessage }}
        </div>
    @endif

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Current Plan</p>
                <h2 class="mt-1 text-xl font-semibold text-zinc-900 dark:text-white">
                    {{ $activePlan?->name ?? 'Unlimited (Admin / Unmetered)' }}
                </h2>
                @if ($activeSubscription)
                    <p class="text-xs text-zinc-500 dark:text-zinc-400 mt-1">
                        Status: <span class="font-medium text-emerald-600 dark:text-emerald-400">{{ $activeSubscription->status->label() }}</span>
                        · Cycle: {{ $activeSubscription->billing_cycle->label() }}
                        @if ($activeSubscription->ends_at)
                            · Valid until {{ $activeSubscription->ends_at->format('M d, Y') }}
                        @endif
                    </p>
                @endif
            </div>

            @if ($activeSubscription)
                <flux:button
                    type="button"
                    size="sm"
                    variant="danger"
                    wire:click="cancelSubscription('{{ $activeSubscription->public_id }}')"
                    wire:confirm="Cancel your active subscription?"
                >
                    Cancel Subscription
                </flux:button>
            @endif
        </div>

        @if ($activePlan)
            <div class="grid gap-3 sm:grid-cols-3 pt-2 border-t border-zinc-200 dark:border-zinc-800">
                @foreach ($quotas as $quota)
                    @php $limit = $activePlan->quotaLimit($quota); @endphp
                    <div class="rounded-lg bg-zinc-50 dark:bg-zinc-950/60 px-3 py-2">
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ $quota->label() }}</p>
                        <p class="text-sm font-semibold text-zinc-900 dark:text-white">
                            {{ $limit === null ? 'Unlimited' : number_format($limit) }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @if ($plans->isNotEmpty() && count($enabledGateways) > 0)
        <form wire:submit="startCheckout" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-5">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Upgrade or Renew Plan</h2>

            <div class="grid gap-4 md:grid-cols-3">
                <flux:select wire:model.live="selected_plan_slug" label="Select Plan">
                    @foreach ($plans as $plan)
                        <option value="{{ $plan->slug }}">
                            {{ $plan->name }} — {{ $plan->priceFor(\Modules\Billing\Enums\BillingCycle::from($billing_cycle))->format() }}
                        </option>
                    @endforeach
                </flux:select>

                <flux:select wire:model.live="billing_cycle" label="Billing Cycle">
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                </flux:select>

                <flux:select wire:model.live="gateway" label="Payment Gateway">
                    @foreach ($enabledGateways as $gw)
                        <option value="{{ $gw->driver()->value }}">{{ $gw->driver()->label() }}</option>
                    @endforeach
                </flux:select>
            </div>

            @if ($gateway === 'bank_transfer')
                <div class="rounded-lg border border-indigo-200 dark:border-indigo-900 bg-indigo-50/50 dark:bg-indigo-950/30 p-4 space-y-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700 dark:text-indigo-300">Bank Transfer Instructions</p>
                    <pre class="whitespace-pre-wrap text-xs text-zinc-700 dark:text-zinc-200 font-sans">{{ $bankInstructions }}</pre>

                    <div class="grid gap-4 md:grid-cols-2 pt-2">
                        <flux:input
                            wire:model="bank_reference"
                            label="Bank Transfer Reference / Trx ID"
                            placeholder="e.g. NPSB-2027-88412"
                            required
                        />
                        <div>
                            <label class="block text-sm font-medium text-zinc-700 dark:text-zinc-200 mb-1">Payment Receipt (JPG, PNG, or PDF — optional)</label>
                            <input type="file" wire:model="receipt" accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-xs text-zinc-600 dark:text-zinc-300" />
                            @error('receipt')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">
                    {{ $gateway === 'bank_transfer' ? 'Submit Bank Transfer for Approval' : 'Proceed to Payment' }}
                </flux:button>
            </div>
        </form>
    @endif

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Invoices &amp; Payment History</h2>

        @if ($invoices->isEmpty())
            <p class="py-6 text-center text-sm text-zinc-500 dark:text-zinc-400">No invoices issued yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-800 text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase text-zinc-500 dark:text-zinc-400">
                            <th class="py-2 pr-4">Invoice</th>
                            <th class="py-2 pr-4">Plan</th>
                            <th class="py-2 pr-4">Gateway</th>
                            <th class="py-2 pr-4">Total</th>
                            <th class="py-2 pr-4">Status</th>
                            <th class="py-2 pr-4">Date</th>
                            <th class="py-2 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td class="py-3 pr-4 font-mono text-xs text-zinc-900 dark:text-white">{{ $invoice->invoice_number }}</td>
                                <td class="py-3 pr-4 text-zinc-700 dark:text-zinc-200">
                                    {{ $invoice->billing_snapshot['plan_name'] ?? $invoice->plan->name }}
                                    <span class="text-xs text-zinc-400">({{ $invoice->billing_cycle->label() }})</span>
                                </td>
                                <td class="py-3 pr-4 text-zinc-600 dark:text-zinc-300">{{ $invoice->gateway->label() }}</td>
                                <td class="py-3 pr-4 font-semibold text-zinc-900 dark:text-white">{{ $invoice->totalMoney()->format() }}</td>
                                <td class="py-3 pr-4">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $invoice->status->value === 'paid' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
                                        {{ $invoice->status->label() }}
                                    </span>
                                </td>
                                <td class="py-3 pr-4 text-xs text-zinc-500">{{ $invoice->created_at?->format('M d, Y') }}</td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('billing.invoices.show', ['publicId' => $invoice->public_id]) }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline text-xs font-medium">
                                        View / Print
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
