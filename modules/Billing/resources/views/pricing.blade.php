<x-layouts.public :title="t_ui('nav_pricing', 'Pricing')" max-width="max-w-6xl" main-class="py-14 space-y-10">
    <div class="text-center max-w-2xl mx-auto space-y-4">
            <h1 class="text-3xl sm:text-4xl font-bold tracking-tight">{{ __('Simple, Transparent Plans') }}</h1>
            <p class="text-zinc-600 dark:text-zinc-400">
                {{ __('Scale your short links, QR codes, Bio profiles, custom domains, campaigns, and team workspaces with PayPal, bKash, or Bank Transfer.') }}
            </p>

            <div class="inline-flex rounded-full border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-1 text-sm" role="group" aria-label="Billing cycle">
                <button
                    type="button"
                    data-cycle-toggle="monthly"
                    aria-pressed="true"
                    class="rounded-full px-4 py-1.5 font-medium transition bg-indigo-600 text-white"
                >
                    {{ __('Monthly') }}
                </button>
                <button
                    type="button"
                    data-cycle-toggle="yearly"
                    aria-pressed="false"
                    class="rounded-full px-4 py-1.5 font-medium transition text-zinc-600 dark:text-zinc-300"
                >
                    {{ __('Yearly (Save 2 Months)') }}
                </button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            @foreach ($plans as $plan)
                @php
                    $monthly = $plan->priceFor(\Modules\Billing\Enums\BillingCycle::Monthly);
                    $yearly = $plan->priceFor(\Modules\Billing\Enums\BillingCycle::Yearly);
                @endphp
                <div class="rounded-2xl border {{ $plan->is_featured ? 'border-indigo-500 ring-2 ring-indigo-500/20' : 'border-zinc-200 dark:border-zinc-800' }} bg-white dark:bg-zinc-900 p-7 flex flex-col justify-between space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-xl font-semibold">{{ $plan->name }}</h2>
                            @if ($plan->is_featured)
                                <span class="rounded-full bg-indigo-100 dark:bg-indigo-950 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 dark:text-indigo-300">{{ __('Popular') }}</span>
                            @endif
                        </div>

                        @if ($plan->description)
                            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $plan->description }}</p>
                        @endif

                        <div>
                            <p data-price-cycle="monthly" class="text-3xl font-bold">
                                {{ $monthly->minorUnits === 0 ? __('Free') : $monthly->format() }}
                                @if ($monthly->minorUnits > 0)
                                    <span class="text-sm font-normal text-zinc-500">{{ __('/month') }}</span>
                                @endif
                            </p>
                            <p data-price-cycle="yearly" class="hidden text-3xl font-bold">
                                {{ $yearly->minorUnits === 0 ? __('Free') : $yearly->format() }}
                                @if ($yearly->minorUnits > 0)
                                    <span class="text-sm font-normal text-zinc-500">{{ __('/year') }}</span>
                                @endif
                            </p>
                        </div>

                        <ul class="space-y-2 border-t border-zinc-200 dark:border-zinc-800 pt-4 text-sm text-zinc-700 dark:text-zinc-300">
                            @foreach ($quotas as $quota)
                                @php $limit = $plan->toData()->quotaLimit($quota); @endphp
                                <li class="flex justify-between">
                                    <span>{{ __($quota->label()) }}</span>
                                    <span class="font-semibold">{{ $limit === null ? __('Unlimited') : number_format($limit) }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <ul class="space-y-1.5 border-t border-zinc-200 dark:border-zinc-800 pt-4 text-xs">
                            @foreach ($features as $feature)
                                @php $allowed = $plan->toData()->allowsFeature($feature); @endphp
                                <li class="{{ $allowed ? 'text-emerald-700 dark:text-emerald-400' : 'text-zinc-400 line-through' }}">
                                    {{ $allowed ? '✓' : '×' }} {{ __($feature->label()) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div>
                        @if ($monthly->minorUnits === 0)
                            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="block w-full rounded-xl border border-zinc-300 dark:border-zinc-700 py-2.5 text-center text-sm font-semibold hover:bg-zinc-100 dark:hover:bg-zinc-800">
                                {{ __('Start Free') }}
                            </a>
                        @else
                            <a
                                data-plan-cta
                                data-base-url="{{ route('billing.index') }}?plan={{ $plan->slug }}"
                                href="{{ route('billing.index') }}?plan={{ $plan->slug }}&cycle=monthly"
                                class="block w-full rounded-xl bg-indigo-600 py-2.5 text-center text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                {{ __('Choose :plan', ['plan' => $plan->name]) }}
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

    <script>
        (function () {
            const buttons = document.querySelectorAll('[data-cycle-toggle]');
            const priceNodes = document.querySelectorAll('[data-price-cycle]');
            const ctaNodes = document.querySelectorAll('[data-plan-cta]');

            function setCycle(cycle) {
                buttons.forEach((btn) => {
                    const active = btn.getAttribute('data-cycle-toggle') === cycle;
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                    btn.classList.toggle('bg-indigo-600', active);
                    btn.classList.toggle('text-white', active);
                    btn.classList.toggle('text-zinc-600', !active);
                    btn.classList.toggle('dark:text-zinc-300', !active);
                });

                priceNodes.forEach((node) => {
                    const match = node.getAttribute('data-price-cycle') === cycle;
                    node.classList.toggle('hidden', !match);
                });

                ctaNodes.forEach((link) => {
                    const base = link.getAttribute('data-base-url');
                    if (base) {
                        link.setAttribute('href', base + '&cycle=' + cycle);
                    }
                });
            }

            buttons.forEach((btn) => {
                btn.addEventListener('click', () => {
                    setCycle(btn.getAttribute('data-cycle-toggle') || 'monthly');
                });
            });
        })();
    </script>
</x-layouts.public>
