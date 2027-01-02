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
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Create Short Link</h2>
            <span class="inline-flex items-center rounded-full bg-zinc-100 dark:bg-zinc-800 px-2.5 py-0.5 text-xs font-medium text-zinc-600 dark:text-zinc-300">
                Workspace: {{ $currentWorkspace->name }}
            </span>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <flux:input wire:model="original_url" label="Destination URL" type="url" placeholder="https://example.com/campaign" required />
            </div>

            @if (count($availableDomains) > 0)
                <div>
                    <flux:select wire:model="domain_id" label="Short Domain">
                        @foreach ($availableDomains as $domain)
                            <option value="{{ $domain->id }}">
                                {{ $domain->host }}{{ $domain->isSystem ? '' : ' (Custom)' }}
                            </option>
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

        <details class="rounded-lg border border-zinc-200 dark:border-zinc-800 bg-zinc-50/70 dark:bg-zinc-950/40 p-4">
            <summary class="cursor-pointer text-sm font-medium text-zinc-700 dark:text-zinc-200 select-none">
                Advanced Options — UTMs, Geo/Device Targeting, Splash/Overlay &amp; Tracking Pixels
            </summary>

            <div class="mt-4 space-y-5">
                <div class="space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">UTM &amp; Custom Parameters</p>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <flux:input wire:model="utm_source" label="utm_source" placeholder="facebook" />
                        <flux:input wire:model="utm_medium" label="utm_medium" placeholder="cpc" />
                        <flux:input wire:model="utm_campaign" label="utm_campaign" placeholder="spring_sale" />
                        <flux:input wire:model="utm_term" label="utm_term" placeholder="vps" />
                        <flux:input wire:model="utm_content" label="utm_content" placeholder="banner_a" />
                        <div class="grid grid-cols-2 gap-2">
                            <flux:input wire:model="custom_param_key" label="Custom Key" placeholder="aff" />
                            <flux:input wire:model="custom_param_value" label="Value" placeholder="jp10" />
                        </div>
                    </div>
                </div>

                <div class="space-y-2 border-t border-zinc-200 dark:border-zinc-800 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Geo or Device Targeting Rule (optional)</p>
                    <div class="grid gap-3 sm:grid-cols-4">
                        <flux:select wire:model.live="target_rule_type" label="Rule Type">
                            <option value="">None</option>
                            <option value="geo">Geo (Country / State)</option>
                            <option value="device">Device Type</option>
                        </flux:select>

                        @if ($target_rule_type === 'geo')
                            <flux:input wire:model="target_country" label="Country ISO2" placeholder="BD" maxlength="2" />
                            <flux:input wire:model="target_region" label="State / Region (optional)" placeholder="Dhaka" />
                        @elseif ($target_rule_type === 'device')
                            <flux:select wire:model="target_device" label="Device">
                                <option value="">Select device</option>
                                <option value="mobile">Mobile</option>
                                <option value="desktop">Desktop</option>
                                <option value="tablet">Tablet</option>
                            </flux:select>
                        @endif

                        @if ($target_rule_type !== '')
                            <div class="sm:col-span-2">
                                <flux:input wire:model="target_url" label="Targeted Destination URL" type="url" placeholder="https://example.com/bd" />
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-3 border-t border-zinc-200 dark:border-zinc-800 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:text-zinc-400">Splash, Overlay &amp; Tracking Pixels</p>
                    <div class="grid gap-3 md:grid-cols-2">
                        <flux:select wire:model="splash_page_id" label="Splash / CTA Overlay">
                            <option value="">Direct Redirect (No Splash)</option>
                            @foreach ($availableSplashes as $splash)
                                <option value="{{ $splash->id }}">
                                    {{ $splash->name }} ({{ ucfirst($splash->kind->value) }})
                                </option>
                            @endforeach
                        </flux:select>

                        <div class="flex items-end pb-2">
                            <flux:checkbox wire:model="auto_media_splash" label="Auto-embed media page (YouTube, Vimeo, TikTok, SoundCloud, Spotify)" />
                        </div>
                    </div>

                    @if (count($availablePixels) > 0)
                        <div>
                            <p class="text-xs font-medium text-zinc-600 dark:text-zinc-400 mb-2">Attach Tracking Pixels</p>
                            <div class="grid gap-2 sm:grid-cols-3">
                                @foreach ($availablePixels as $pixel)
                                    <label class="inline-flex items-center gap-2 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-2 text-xs text-zinc-700 dark:text-zinc-200 cursor-pointer">
                                        <input type="checkbox" wire:model="selected_pixels" value="{{ $pixel->id }}" class="rounded border-zinc-300 dark:border-zinc-600 text-indigo-600 focus:ring-indigo-500" />
                                        <span class="truncate">{{ $pixel->name }} <span class="text-zinc-400">({{ $pixel->provider->label() }})</span></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </details>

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
                <div class="w-full sm:w-72 shrink-0">
                    <flux:input wire:model.live.debounce.300ms="search" placeholder="Search slug, title, or URL..." />
                </div>
                <div class="w-full sm:w-44 shrink-0">
                    <flux:select wire:model.live="statusFilter">
                        <option value="">All Statuses</option>
                        <option value="active">Active</option>
                        <option value="disabled">Disabled</option>
                        <option value="archived">Archived</option>
                    </flux:select>
                </div>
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
