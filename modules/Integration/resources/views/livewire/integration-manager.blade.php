<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    @if ($newSigningSecret)
        <div class="rounded-xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 p-4 space-y-1">
            <p class="text-xs font-semibold uppercase text-amber-800 dark:text-amber-300">Webhook HMAC Signing Secret (Shown Once)</p>
            <code class="block rounded bg-zinc-900 px-3 py-2 text-xs text-emerald-300 break-all">{{ $newSigningSecret }}</code>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        <form wire:submit="createWebhook" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Outgoing Webhooks &amp; Zapier Hooks</h2>
            <flux:input wire:model="name" label="Endpoint Name" placeholder="Zapier New Link Trigger" required />
            <flux:input wire:model="url" label="Target HTTPS URL" type="url" placeholder="https://hooks.zapier.com/hooks/catch/..." required />

            <div class="space-y-2">
                <p class="text-xs font-medium text-zinc-600 dark:text-zinc-400">Subscribed Events</p>
                <div class="flex gap-4 text-sm">
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" wire:model="events" value="link.created" class="rounded" />
                        <span>link.created</span>
                    </label>
                    <label class="inline-flex items-center gap-2">
                        <input type="checkbox" wire:model="events" value="link.clicked" class="rounded" />
                        <span>link.clicked</span>
                    </label>
                </div>
            </div>

            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                <span>Zapier REST Hook Subscribe URL:</span>
                <code class="mt-1 block overflow-x-auto whitespace-nowrap rounded bg-zinc-100 dark:bg-zinc-800 px-2 py-1 font-mono text-[11px] text-zinc-700 dark:text-zinc-200">{{ $zapierSubscribeUrl }}</code>
            </div>

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">Register Webhook</flux:button>
            </div>
        </form>

        <form wire:submit="connectSlack" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Slack Slash Command (/shorten)</h2>
            <div class="text-xs text-zinc-500 dark:text-zinc-400">
                <span>Configure Request URL in your Slack App to:</span>
                <code class="mt-1 block overflow-x-auto whitespace-nowrap rounded bg-zinc-100 dark:bg-zinc-800 px-2 py-1 font-mono text-[11px] text-zinc-700 dark:text-zinc-200">{{ $slackCommandUrl }}</code>
            </div>
            <flux:input wire:model="slack_team_id" label="Slack Team ID" placeholder="T0123456789" required />
            <flux:input wire:model="slack_team_name" label="Slack Workspace Name" placeholder="JoypurHost Ops" required />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">Link Slack Team</flux:button>
            </div>

            @if ($slackInstallations->isNotEmpty())
                <div class="border-t border-zinc-200 dark:border-zinc-800 pt-3 space-y-1 text-xs">
                    @foreach ($slackInstallations as $inst)
                        <p class="text-emerald-700 dark:text-emerald-400">✓ {{ $inst->team_name }} ({{ $inst->slack_team_id }})</p>
                    @endforeach
                </div>
            @endif
        </form>
    </div>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-3">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Registered Webhooks</h2>
        @if ($endpoints->isEmpty())
            <p class="text-sm text-zinc-500 dark:text-zinc-400">No webhook endpoints registered yet.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($endpoints as $ep)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-medium text-zinc-900 dark:text-white">{{ $ep->name }} <span class="text-xs text-zinc-400">({{ $ep->source }})</span></p>
                            <p class="text-xs font-mono text-zinc-500 truncate">{{ $ep->url }}</p>
                            <p class="text-xs text-zinc-400">Events: {{ implode(', ', $ep->events) }}</p>
                        </div>
                        <flux:button type="button" size="sm" variant="danger" wire:click="deleteWebhook('{{ $ep->public_id }}')" wire:confirm="Remove this webhook?">
                            Delete
                        </flux:button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
