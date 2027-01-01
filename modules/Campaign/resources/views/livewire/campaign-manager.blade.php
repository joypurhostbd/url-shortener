<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    <form wire:submit="createCampaign" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Create Campaign &amp; Link Rotator</h2>
        <div class="grid gap-4 md:grid-cols-2">
            <flux:input wire:model="name" label="Campaign Name" placeholder="Q1 Cloud Launch" required />
            <flux:input wire:model="slug" label="Slug (/c/slug & /r/slug)" placeholder="q1-cloud" required />
            <div class="md:col-span-2">
                <flux:textarea wire:model="description" label="Description (optional)" rows="2" />
            </div>
            <flux:select wire:model="rotator_mode" label="Rotator Algorithm">
                <option value="sequential">Sequential (Round-Robin)</option>
                <option value="weighted">Weighted Random</option>
            </flux:select>
            <div class="flex items-center gap-4 pt-6">
                <flux:checkbox wire:model="is_public" label="Public Campaign Hub (/c/slug)" />
                <flux:checkbox wire:model="rotator_enabled" label="Enable Rotator (/r/slug)" />
            </div>
        </div>
        <div class="flex justify-end">
            <flux:button type="submit" variant="primary">Create Campaign</flux:button>
        </div>
    </form>

    @if ($campaigns->isNotEmpty() && count($availableLinks) > 0)
        <form wire:submit="attachLink" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Attach Link to Campaign</h2>
            <div class="grid gap-3 md:grid-cols-4">
                <flux:select wire:model="selected_campaign_id" label="Campaign" required>
                    <option value="">Select campaign...</option>
                    @foreach ($campaigns as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </flux:select>
                <div class="md:col-span-2">
                    <flux:select wire:model="attach_link_id" label="Short Link" required>
                        <option value="">Select link...</option>
                        @foreach ($availableLinks as $l)
                            <option value="{{ $l->id }}">/{{ $l->slug }} — {{ $l->title ?: $l->originalUrl }}</option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:input wire:model="attach_weight" label="Weight (1-100)" type="number" min="1" max="100" />
            </div>
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary" size="sm">Attach Link</flux:button>
            </div>
        </form>
    @endif

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Your Campaigns</h2>
        @if ($campaigns->isEmpty())
            <p class="py-6 text-center text-sm text-zinc-500">No campaigns yet.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($campaigns as $campaign)
                    <div class="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <p class="font-semibold text-zinc-900 dark:text-white">
                                {{ $campaign->name }}
                                <span class="ml-2 rounded-full bg-indigo-100 dark:bg-indigo-950 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:text-indigo-300">{{ $campaign->items->count() }} links</span>
                            </p>
                            <div class="flex flex-wrap gap-3 text-xs">
                                @if ($campaign->is_public)
                                    <a href="{{ route('campaign.hub', ['slug' => $campaign->slug]) }}" target="_blank" class="text-indigo-600 dark:text-indigo-400 hover:underline">Hub: /c/{{ $campaign->slug }}</a>
                                @endif
                                @if ($campaign->rotator_enabled)
                                    <a href="{{ route('campaign.rotator', ['slug' => $campaign->slug]) }}" target="_blank" class="text-emerald-600 dark:text-emerald-400 hover:underline">Rotator ({{ $campaign->rotator_mode->value }}): /r/{{ $campaign->slug }}</a>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-xs text-zinc-500">{{ number_format($campaign->views_count) }} views</span>
                            <flux:button size="sm" variant="ghost" :href="route('campaigns.analytics', ['publicId' => $campaign->public_id])" wire:navigate>Stats</flux:button>
                            <flux:button type="button" size="sm" variant="danger" wire:click="deleteCampaign('{{ $campaign->public_id }}')" wire:confirm="Delete this campaign?">Delete</flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
