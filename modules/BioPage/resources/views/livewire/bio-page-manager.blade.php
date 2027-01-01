<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    <form wire:submit="createPage" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Create Link-in-Bio Profile</h2>

        <div class="grid gap-4 md:grid-cols-2">
            <flux:input wire:model="slug" label="Public Handle (/@handle)" placeholder="joypurhost" required />
            <flux:input wire:model="title" label="Profile Title" placeholder="JoypurHost Cloud & Hosting" required />
            <div class="md:col-span-2">
                <flux:textarea wire:model="bio" label="Short Bio (optional)" rows="2" placeholder="Fast NVMe hosting, VPS, and colocation in Bangladesh." />
            </div>
            <flux:select wire:model="preset" label="Starting Theme">
                @foreach ($presets as $themeName)
                    <option value="{{ $themeName }}">{{ ucfirst($themeName) }}</option>
                @endforeach
            </flux:select>
        </div>

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary">Create Bio Page</flux:button>
        </div>
    </form>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Your Bio Pages</h2>

        @if ($pages->isEmpty())
            <p class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No Bio pages yet. Create your first profile above.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($pages as $page)
                    <div class="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-zinc-900 dark:text-white">{{ $page->title }}</span>
                                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $page->is_published ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300' }}">
                                    {{ $page->is_published ? 'Published' : 'Draft' }}
                                </span>
                                <span class="text-xs text-zinc-500">{{ $page->blocks_count }} blocks</span>
                            </div>
                            <a href="{{ route('bio.public', ['slug' => $page->slug]) }}" target="_blank" rel="noopener noreferrer" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline block truncate">
                                {{ route('bio.public', ['slug' => $page->slug]) }}
                            </a>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <span class="text-xs font-medium text-zinc-600 dark:text-zinc-300 px-2">{{ number_format($page->views_count) }} views</span>
                            <flux:button size="sm" variant="ghost" :href="route('bio.analytics', ['publicId' => $page->public_id])" wire:navigate>Stats</flux:button>
                            <flux:button size="sm" variant="primary" :href="route('bio.edit', ['publicId' => $page->public_id])" wire:navigate>Edit</flux:button>
                            <flux:button type="button" size="sm" variant="danger" wire:click="deletePage('{{ $page->public_id }}')" wire:confirm="Delete this Bio page?">Delete</flux:button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4">{{ $pages->links() }}</div>
        @endif
    </div>
</div>
