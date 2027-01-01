<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50 dark:bg-indigo-950/50 px-4 py-3 text-sm text-indigo-800 dark:text-indigo-200">
            {{ $flashMessage }}
        </div>
    @endif

    <form wire:submit="addDomain" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Connect Custom Domain</h2>

        <div class="grid gap-4 md:grid-cols-4">
            <div class="md:col-span-2">
                <flux:input wire:model="host" label="Hostname" placeholder="go.yourdomain.com" required />
            </div>
            <flux:select wire:model="scheme" label="Protocol">
                <option value="https">HTTPS</option>
                <option value="http">HTTP</option>
            </flux:select>
            <flux:select wire:model="verification_method" label="Verification Method">
                <option value="txt">DNS TXT Record</option>
                <option value="cname">DNS CNAME Record</option>
            </flux:select>
        </div>

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary">Add Custom Domain</flux:button>
        </div>
    </form>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Your Custom Domains</h2>

        @if ($domains->isEmpty())
            <p class="py-6 text-center text-sm text-zinc-500">No custom domains connected yet.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($domains as $domain)
                    <div class="py-4 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-mono font-semibold text-zinc-900 dark:text-white">{{ $domain->scheme }}://{{ $domain->host }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $domain->status->value === 'active' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300' }}">
                                    {{ $domain->status->label() }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if ($domain->status->value !== 'active')
                                    <flux:button type="button" size="sm" variant="primary" wire:click="verifyDomain('{{ $domain->public_id }}')">Verify DNS</flux:button>
                                @endif
                                <flux:button type="button" size="sm" variant="danger" wire:click="deleteDomain('{{ $domain->public_id }}')" wire:confirm="Remove this custom domain?">Remove</flux:button>
                            </div>
                        </div>

                        @if ($domain->status->value !== 'active')
                            <div class="rounded-lg bg-zinc-50 dark:bg-zinc-950 border border-zinc-200 dark:border-zinc-800 p-3 text-xs space-y-1 font-mono">
                                @if ($domain->verification_method->value === 'txt')
                                    <p><span class="text-zinc-500">TXT Host:</span> _joypurhost-verify.{{ $domain->host }}</p>
                                    <p><span class="text-zinc-500">TXT Value:</span> {{ $domain->verification_token }}</p>
                                @else
                                    <p><span class="text-zinc-500">CNAME Host:</span> {{ $domain->host }}</p>
                                    <p><span class="text-zinc-500">CNAME Target:</span> {{ $cnameTarget }}</p>
                                @endif
                                @if ($domain->verification_error)
                                    <p class="text-red-600 dark:text-red-400 font-sans pt-1">{{ $domain->verification_error }}</p>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
