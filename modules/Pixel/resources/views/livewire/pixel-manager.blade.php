<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    <form wire:submit="createPixel" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Add Tracking Pixel (16 Supported Providers)</h2>

        <div class="grid gap-4 md:grid-cols-3">
            <flux:input wire:model="name" label="Label" placeholder="Main Meta Ads Pixel" required />
            <flux:select wire:model="provider" label="Provider">
                @foreach ($providers as $p)
                    <option value="{{ $p->value }}">{{ $p->label() }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="pixel_id" label="Pixel / Tag ID" placeholder="123456789012345" required />
        </div>

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary">Save Pixel</flux:button>
        </div>
    </form>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Saved Tracking Pixels</h2>
        @if ($pixels->isEmpty())
            <p class="py-6 text-center text-sm text-zinc-500">No tracking pixels configured yet.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($pixels as $pixel)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $pixel->name }}</p>
                            <p class="text-xs text-zinc-500">{{ $pixel->provider->label() }} · <span class="font-mono">{{ $pixel->pixel_id }}</span></p>
                        </div>
                        <flux:button type="button" size="sm" variant="danger" wire:click="deletePixel('{{ $pixel->public_id }}')" wire:confirm="Delete this pixel?">Delete</flux:button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
