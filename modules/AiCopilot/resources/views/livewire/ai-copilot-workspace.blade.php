<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs text-zinc-500">Monthly AI Credits ({{ $balance['period'] }})</p>
            <p class="mt-1 text-2xl font-semibold text-indigo-600 dark:text-indigo-400">
                {{ number_format($balance['remaining']) }} <span class="text-sm font-normal text-zinc-400">/ {{ number_format($balance['limit']) }}</span>
            </p>
        </div>
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs text-zinc-500">Credits Used This Month</p>
            <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">{{ number_format($balance['used']) }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <flux:select wire:model="provider" label="AI Provider">
                <option value="">Platform Default</option>
                @foreach ($configuredDrivers as $driver)
                    <option value="{{ $driver->value }}">{{ $driver->label() }}</option>
                @endforeach
            </flux:select>
        </div>
    </div>

    @error('ai')
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
    @enderror
    @error('provider')
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="generateSlugs" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5 space-y-3">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Smart Slug Suggestions</h2>
            <flux:input wire:model="slug_url" label="Destination URL" type="url" placeholder="https://joypurhost.com/vps" required />
            <flux:input wire:model="slug_context" label="Campaign Context (optional)" placeholder="Eid NVMe 30% offer" />
            <flux:button type="submit" variant="primary" class="w-full">Generate Slugs</flux:button>

            @if (count($slugResults) > 0)
                <div class="pt-2 flex flex-wrap gap-2">
                    @foreach ($slugResults as $slug)
                        <span class="rounded-full bg-indigo-100 dark:bg-indigo-950 px-2.5 py-1 font-mono text-xs text-indigo-700 dark:text-indigo-300">/{{ $slug }}</span>
                    @endforeach
                </div>
            @endif
        </form>

        <form wire:submit="generateBio" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5 space-y-3">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Bio Profile Copy Draft</h2>
            <flux:input wire:model="bio_brand" label="Brand / Creator Name" placeholder="JoypurHost Cloud" required />
            <flux:input wire:model="bio_niche" label="Niche / Offer" placeholder="NVMe VPS & Colocation in Bangladesh" required />
            <flux:button type="submit" variant="primary" class="w-full">Generate Bio Copy</flux:button>

            @if ($bioResult)
                <pre class="mt-2 whitespace-pre-wrap rounded-lg bg-zinc-50 dark:bg-zinc-950 p-3 text-xs text-zinc-700 dark:text-zinc-200 font-sans">{{ $bioResult }}</pre>
            @endif
        </form>

        <form wire:submit="generateInsights" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5 space-y-3">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Click Analytics Insights</h2>
            <flux:select wire:model="insight_link_public_id" label="Select Short Link" required>
                <option value="">Choose a link...</option>
                @foreach ($userLinks as $link)
                    <option value="{{ $link->publicId }}">/{{ $link->slug }} ({{ $link->clicksCount }} clicks)</option>
                @endforeach
            </flux:select>
            <flux:button type="submit" variant="primary" class="w-full">Analyze 30-Day Traffic</flux:button>

            @if ($insightResult)
                <pre class="mt-2 whitespace-pre-wrap rounded-lg bg-zinc-50 dark:bg-zinc-950 p-3 text-xs text-zinc-700 dark:text-zinc-200 font-sans">{{ $insightResult }}</pre>
            @endif
        </form>
    </div>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-3">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Recent AI Usage</h2>
        @if ($recentLogs->isEmpty())
            <p class="text-sm text-zinc-500">No AI requests logged yet.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800 text-sm">
                @foreach ($recentLogs as $log)
                    <div class="py-2 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium text-zinc-900 dark:text-white truncate">{{ $log->feature->label() }} — {{ $log->prompt_summary }}</p>
                            <p class="text-xs text-zinc-500">{{ $log->provider->label() }} ({{ $log->model }}) · {{ $log->duration_ms }}ms</p>
                        </div>
                        <span class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 shrink-0">-{{ $log->credits_cost }} cr</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
