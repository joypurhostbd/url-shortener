<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Short Links</p>
            <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">{{ number_format($totalLinks) }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Active Links</p>
            <p class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($activeLinks) }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Total Clicks</p>
            <p class="mt-1 text-2xl font-semibold text-indigo-600 dark:text-indigo-400">{{ number_format($totalClicks) }}</p>
        </div>
    </div>

    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    <form wire:submit="createLink" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Create Short Link</h2>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <flux:input wire:model="original_url" label="Destination URL" type="url" placeholder="https://example.com/campaign" required />
            </div>

            @if (count($systemDomains) > 0)
                <div>
                    <flux:select wire:model="domain_id" label="Short Domain">
                        @foreach ($systemDomains as $domain)
                            <option value="{{ $domain->id }}">{{ $domain->host }}</option>
                        @endforeach
                    </flux:select>
                </div>
            @endif

            <div>
                <flux:input wire:model="custom_slug" label="Custom Alias (optional)" placeholder="launch-2027" />
            </div>

            <div>
                <flux:input wire:model="title" label="Title (optional)" placeholder="Spring Hosting Promo" />
            </div>

            <div>
                <flux:select wire:model="redirect_type" label="Redirect Type">
                    <option value="302">302 Temporary (Recommended)</option>
                    <option value="301">301 Permanent</option>
                </flux:select>
            </div>

            <div>
                <flux:input wire:model="password" label="Password Protection (optional)" type="password" placeholder="Leave blank for public access" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model="expires_at" label="Expires At" type="datetime-local" />
                <flux:input wire:model="max_clicks" label="Max Clicks" type="number" min="1" placeholder="Unlimited" />
            </div>
        </div>

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary">Create Short Link</flux:button>
        </div>
    </form>

    @if ($editingPublicId)
        <form wire:submit="saveEdit" class="rounded-xl border border-indigo-300 dark:border-indigo-700 bg-indigo-50/40 dark:bg-indigo-950/30 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Edit Short Link</h2>
                <flux:button type="button" size="sm" variant="ghost" wire:click="cancelEdit">Cancel</flux:button>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <flux:input wire:model="edit_original_url" label="Destination URL" type="url" required />
                </div>
                <flux:input wire:model="edit_title" label="Title" />
                <flux:select wire:model="edit_status" label="Status">
                    <option value="active">Active</option>
                    <option value="disabled">Disabled</option>
                    <option value="archived">Archived</option>
                </flux:select>
                <flux:select wire:model="edit_redirect_type" label="Redirect Type">
                    <option value="302">302 Temporary</option>
                    <option value="301">301 Permanent</option>
                </flux:select>
                <flux:input wire:model="edit_password" label="New Password (optional)" type="password" />
                <flux:input wire:model="edit_expires_at" label="Expires At" type="datetime-local" />
                <flux:input wire:model="edit_max_clicks" label="Max Clicks" type="number" min="1" />
                <div class="md:col-span-2">
                    <flux:checkbox wire:model="edit_clear_password" label="Remove existing password protection" />
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <flux:button type="button" variant="ghost" wire:click="cancelEdit">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save Changes</flux:button>
            </div>
        </form>
    @endif

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Your Links</h2>
            <div class="flex flex-col sm:flex-row gap-2">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Search slug, title, or URL..." />
                <flux:select wire:model.live="statusFilter">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="disabled">Disabled</option>
                    <option value="archived">Archived</option>
                </flux:select>
            </div>
        </div>

        @if ($links->isEmpty())
            <p class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No short links yet. Create your first link above.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($links as $link)
                    @php
                        $domain = $domainMap[$link->domain_id] ?? $defaultDomain;
                        $shortUrl = $domain->shortUrl($link->slug);
                    @endphp
                    <div class="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4" x-data="{ copied: false }">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <a href="{{ $shortUrl }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline truncate">
                                    {{ $shortUrl }}
                                </a>
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $link->status->value === 'active' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' }}">
                                    {{ $link->status->label() }}
                                </span>
                                @if ($link->password_hash)
                                    <span class="inline-flex items-center rounded-full bg-amber-100 dark:bg-amber-950 px-2 py-0.5 text-xs font-medium text-amber-800 dark:text-amber-300">Protected</span>
                                @endif
                                @if ($link->expires_at)
                                    <span class="text-xs text-zinc-500 dark:text-zinc-400">Expires {{ $link->expires_at->diffForHumans() }}</span>
                                @endif
                            </div>
                            @if ($link->title)
                                <p class="text-sm font-medium text-zinc-800 dark:text-zinc-200 truncate">{{ $link->title }}</p>
                            @endif
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $link->original_url }}</p>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <span class="text-xs font-medium text-zinc-600 dark:text-zinc-300 px-2">{{ number_format($link->clicks_count) }} clicks</span>
                            <flux:button
                                size="sm"
                                variant="ghost"
                                :href="route('links.analytics', ['publicId' => $link->public_id])"
                                wire:navigate
                            >
                                Stats
                            </flux:button>
                            <flux:button
                                type="button"
                                size="sm"
                                variant="ghost"
                                x-on:click="navigator.clipboard.writeText(@js($shortUrl)); copied = true; setTimeout(() => copied = false, 1500)"
                            >
                                <span x-show="!copied">Copy</span>
                                <span x-show="copied" x-cloak>Copied</span>
                            </flux:button>
                            <flux:button type="button" size="sm" variant="ghost" wire:click="toggleStatus('{{ $link->public_id }}')">
                                {{ $link->status->value === 'active' ? 'Disable' : 'Enable' }}
                            </flux:button>
                            <flux:button type="button" size="sm" variant="ghost" wire:click="startEdit('{{ $link->public_id }}')">Edit</flux:button>
                            <flux:button type="button" size="sm" variant="danger" wire:click="deleteLink('{{ $link->public_id }}')" wire:confirm="Delete this short link?">Delete</flux:button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4">
                {{ $links->links() }}
            </div>
        @endif
    </div>
</div>
