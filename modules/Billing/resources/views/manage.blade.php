<x-layouts::app title="Billing & Plans">
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">Billing &amp; Subscription Plans</h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Manage your JoypurHost Shortener subscription, quotas, and invoices.</p>
            </div>
            <flux:button variant="ghost" :href="route('billing.pricing')">View Public Pricing</flux:button>
        </div>

        <livewire:billing::billing-manager />
    </div>
</x-layouts::app>
