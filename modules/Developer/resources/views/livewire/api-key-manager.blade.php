<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    @if ($plainTextToken)
        <div class="rounded-xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 p-5 space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-amber-800 dark:text-amber-300">Copy Your New API Token (Shown Once)</p>
            <code class="block rounded-lg bg-zinc-900 px-3 py-2 text-xs text-emerald-300 break-all">{{ $plainTextToken }}</code>
        </div>
    @endif

    <form wire:submit="createToken" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Generate API Key</h2>
        <div class="flex flex-col sm:flex-row gap-3 items-end">
            <div class="flex-1 w-full">
                <flux:input wire:model="name" label="Key Name" placeholder="WordPress Blog / Production CLI" required />
            </div>
            <flux:button type="submit" variant="primary">Create Key</flux:button>
        </div>
    </form>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Active API Keys</h2>

        @if ($tokens->isEmpty())
            <p class="py-4 text-sm text-zinc-500 dark:text-zinc-400">No API keys created yet.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($tokens as $token)
                    <div class="py-3 flex items-center justify-between gap-4">
                        <div>
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $token->name }}</p>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400">
                                Created {{ $token->created_at?->diffForHumans() }}
                                · Last used: {{ $token->last_used_at?->diffForHumans() ?? 'Never' }}
                            </p>
                        </div>
                        <flux:button type="button" size="sm" variant="danger" wire:click="revokeToken({{ $token->id }})" wire:confirm="Revoke this API key?">
                            Revoke
                        </flux:button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-3">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Quick Start Example</h2>
        <pre class="overflow-x-auto rounded-lg bg-zinc-950 p-4 text-xs text-zinc-100"><code>curl -X POST "{{ $apiBaseUrl }}/links" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"url": "https://joypurhost.com/vps", "title": "NVMe VPS"}'</code></pre>
    </div>
</div>
