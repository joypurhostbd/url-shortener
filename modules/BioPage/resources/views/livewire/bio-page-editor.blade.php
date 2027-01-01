<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <a href="{{ route('bio.index') }}" wire:navigate class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">&larr; Back to Bio Pages</a>
            <h1 class="mt-1 text-xl font-semibold text-zinc-900 dark:text-white">Edit Bio: &#64;{{ $page->slug }}</h1>
        </div>
        <div class="flex items-center gap-2">
            <flux:button size="sm" variant="ghost" :href="route('bio.analytics', ['publicId' => $page->public_id])" wire:navigate>View Analytics</flux:button>
            <a href="{{ route('bio.public', ['slug' => $page->slug]) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-indigo-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                Open Public Page
            </a>
        </div>
    </div>

    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="xl:col-span-2 space-y-6">
            <form wire:submit="saveProfile" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Profile &amp; Theme</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model.live="title" label="Display Title" required />
                    <div>
                        <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-300 mb-1">Avatar (PNG/JPG/WebP, max 2MB)</label>
                        <input type="file" wire:model="avatar" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-zinc-500" />
                    </div>
                    <div class="sm:col-span-2">
                        <flux:textarea wire:model.live="bio" label="Bio Description" rows="2" />
                    </div>
                    <flux:input wire:model="seo_title" label="SEO Title (optional)" />
                    <flux:input wire:model="seo_description" label="SEO Description (optional)" />
                </div>

                <div class="border-t border-zinc-200 dark:border-zinc-800 pt-4 space-y-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-medium text-zinc-500">Presets:</span>
                        @foreach ($presets as $p)
                            <flux:button type="button" size="xs" :variant="$preset === $p ? 'primary' : 'ghost'" wire:click="applyPreset('{{ $p }}')">
                                {{ ucfirst($p) }}
                            </flux:button>
                        @endforeach
                    </div>

                    <div class="grid gap-3 grid-cols-2 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs text-zinc-500 mb-1">Background Start</label>
                            <input type="color" wire:model.live="background_color" class="h-9 w-full rounded border border-zinc-300 dark:border-zinc-700" />
                        </div>
                        <div>
                            <label class="block text-xs text-zinc-500 mb-1">Gradient End</label>
                            <input type="color" wire:model.live="gradient_end_color" class="h-9 w-full rounded border border-zinc-300 dark:border-zinc-700" />
                        </div>
                        <div>
                            <label class="block text-xs text-zinc-500 mb-1">Text Color</label>
                            <input type="color" wire:model.live="text_color" class="h-9 w-full rounded border border-zinc-300 dark:border-zinc-700" />
                        </div>
                        <div>
                            <label class="block text-xs text-zinc-500 mb-1">Button Color</label>
                            <input type="color" wire:model.live="button_color" class="h-9 w-full rounded border border-zinc-300 dark:border-zinc-700" />
                        </div>
                        <div>
                            <label class="block text-xs text-zinc-500 mb-1">Button Text</label>
                            <input type="color" wire:model.live="button_text_color" class="h-9 w-full rounded border border-zinc-300 dark:border-zinc-700" />
                        </div>
                        <flux:select wire:model.live="button_style" label="Button Shape">
                            @foreach ($buttonStyles as $bs)
                                <option value="{{ $bs->value }}">{{ $bs->label() }}</option>
                            @endforeach
                        </flux:select>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <div class="flex items-center gap-4">
                            <flux:checkbox wire:model.live="use_gradient" label="Gradient Background" />
                            <flux:checkbox wire:model="is_published" label="Published" />
                        </div>
                        <flux:button type="submit" variant="primary">Save Profile &amp; Theme</flux:button>
                    </div>
                </div>
            </form>

            <form wire:submit="addBlock" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Add Widget Block</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="block_type" label="Block Type">
                        @foreach ($blockTypes as $bt)
                            <option value="{{ $bt->value }}">{{ $bt->label() }}</option>
                        @endforeach
                    </flux:select>

                    @if (in_array($block_type, ['link', 'social', 'heading', 'image', 'video', 'contact'], true))
                        <flux:input wire:model="block_label" label="Label / Heading" placeholder="My Website" />
                    @endif

                    @if ($block_type === 'social')
                        <flux:select wire:model="block_platform" label="Social Platform">
                            <option value="facebook">Facebook</option>
                            <option value="x">X / Twitter</option>
                            <option value="instagram">Instagram</option>
                            <option value="linkedin">LinkedIn</option>
                            <option value="youtube">YouTube</option>
                            <option value="github">GitHub</option>
                            <option value="whatsapp">WhatsApp</option>
                        </flux:select>
                    @endif

                    @if (in_array($block_type, ['link', 'social', 'image', 'video'], true))
                        <div class="sm:col-span-2">
                            <flux:input wire:model="block_url" label="URL" type="url" placeholder="https://..." required />
                            @error('block_url')
                                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    @if (in_array($block_type, ['text', 'contact'], true))
                        <div class="sm:col-span-2">
                            <flux:textarea wire:model="block_content" label="{{ $block_type === 'contact' ? 'Email or Phone' : 'Text Content' }}" rows="2" required />
                        </div>
                    @endif
                </div>

                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary">Add Block</flux:button>
                </div>
            </form>

            <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-3">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Blocks ({{ $page->blocks->count() }})</h2>
                @if ($page->blocks->isEmpty())
                    <p class="text-sm text-zinc-500">Add links, social profiles, headings, or videos above.</p>
                @else
                    <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                        @foreach ($page->blocks as $block)
                            <div class="py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <span class="inline-flex rounded bg-zinc-100 dark:bg-zinc-800 px-2 py-0.5 text-xs font-medium">{{ $block->type->label() }}</span>
                                    <span class="ml-2 text-sm font-medium text-zinc-900 dark:text-white">
                                        {{ $block->data['label'] ?? $block->data['text'] ?? $block->data['content'] ?? 'Divider' }}
                                    </span>
                                    @if (isset($block->data['url']))
                                        <p class="text-xs text-zinc-500 truncate">{{ $block->data['url'] }}</p>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <flux:button type="button" size="xs" variant="ghost" wire:click="moveBlock('{{ $block->public_id }}', 'up')">&uarr;</flux:button>
                                    <flux:button type="button" size="xs" variant="ghost" wire:click="moveBlock('{{ $block->public_id }}', 'down')">&darr;</flux:button>
                                    <flux:button type="button" size="xs" variant="ghost" wire:click="toggleBlock('{{ $block->public_id }}')">{{ $block->is_active ? 'Hide' : 'Show' }}</flux:button>
                                    <flux:button type="button" size="xs" variant="danger" wire:click="deleteBlock('{{ $block->public_id }}')">Remove</flux:button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="flex justify-center">
            <div class="w-full max-w-xs rounded-[2.25rem] border-8 border-zinc-800 overflow-hidden shadow-xl self-start">
                <div class="min-h-[540px] p-6 flex flex-col items-center text-center space-y-4" style="background: {{ $theme->backgroundCss() }}; color: {{ $theme->textColor }};">
                    @if ($page->avatar_path)
                        <img src="{{ Storage::disk(config('biopage.avatar_disk', 'public'))->url($page->avatar_path) }}" alt="{{ $title }}" class="w-20 h-20 rounded-full object-cover border-2 border-white/30" />
                    @else
                        <div class="w-20 h-20 rounded-full bg-white/15 flex items-center justify-center text-xl font-bold">
                            {{ strtoupper(substr($title ?: 'B', 0, 2)) }}
                        </div>
                    @endif
                    <div>
                        <h3 class="font-bold text-lg">{{ $title ?: 'Your Title' }}</h3>
                        @if ($bio)
                            <p class="mt-1 text-xs opacity-80">{{ $bio }}</p>
                        @endif
                    </div>
                    <div class="w-full space-y-2.5 pt-2">
                        @foreach ($page->blocks->where('is_active', true) as $b)
                            @if ($b->type->value === 'link' || $b->type->value === 'social')
                                <div class="w-full px-4 py-2.5 text-xs font-semibold shadow-sm" style="background: {{ $theme->buttonColor }}; color: {{ $theme->buttonTextColor }}; border-radius: {{ $theme->buttonStyle->radiusCss() }};">
                                    {{ $b->data['label'] ?? 'Link' }}
                                </div>
                            @elseif ($b->type->value === 'heading')
                                <p class="pt-2 text-xs font-bold uppercase tracking-wider opacity-75">{{ $b->data['text'] ?? '' }}</p>
                            @elseif ($b->type->value === 'text')
                                <p class="text-xs opacity-85">{{ $b->data['content'] ?? '' }}</p>
                            @elseif ($b->type->value === 'divider')
                                <hr class="border-white/20 my-2" />
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
