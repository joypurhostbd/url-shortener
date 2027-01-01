<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    <form wire:submit="createSplash" class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Create Splash Page or CTA Overlay</h2>

        <div class="grid gap-4 md:grid-cols-2">
            <flux:input wire:model="name" label="Internal Name" placeholder="Eid Hosting Promo Splash" required />
            <flux:select wire:model.live="kind" label="Type">
                <option value="splash">Custom Splash Page (Countdown)</option>
                <option value="overlay">CTA Overlay Banner</option>
            </flux:select>

            @if ($kind === 'overlay')
                <flux:select wire:model.live="overlay_type" label="Overlay Style">
                    @foreach ($overlayTypes as $ot)
                        <option value="{{ $ot->value }}">{{ $ot->label() }}</option>
                    @endforeach
                </flux:select>
            @endif

            <flux:input wire:model="headline" label="Headline" placeholder="Save 30% on NVMe Hosting!" required />
            <div class="md:col-span-2">
                <flux:textarea wire:model="message" label="Message" rows="2" placeholder="Get blazing-fast Bangladesh cloud servers." />
            </div>
            <flux:input wire:model="cta_label" label="CTA Button Label" placeholder="Claim Offer" />
            <flux:input wire:model="cta_url" label="CTA Button URL" type="url" placeholder="https://joypurhost.com/deals" />

            @if ($kind === 'overlay' && $overlay_type === 'coupon')
                <flux:input wire:model="coupon_code" label="Promo Coupon Code" placeholder="JOYPUR30" />
            @endif

            <flux:input wire:model="countdown_seconds" label="Auto-Redirect Countdown (sec)" type="number" min="0" max="60" />
            <div>
                <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-300 mb-1">Brand Accent Color</label>
                <input type="color" wire:model="brand_color" class="h-10 w-full rounded-lg border border-zinc-300 dark:border-zinc-700" />
            </div>
        </div>

        <div class="flex justify-end">
            <flux:button type="submit" variant="primary">Create Page</flux:button>
        </div>
    </form>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Your Splash &amp; Overlay Pages</h2>
        @if ($pages->isEmpty())
            <p class="py-6 text-center text-sm text-zinc-500">No splash or overlay pages yet.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($pages as $page)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $page->name }}</p>
                            <p class="text-xs text-zinc-500">
                                {{ $page->kind->label() }}
                                @if ($page->overlay_type)
                                    · {{ $page->overlay_type->label() }}
                                @endif
                                · {{ $page->countdown_seconds }}s countdown
                            </p>
                        </div>
                        <flux:button type="button" size="sm" variant="danger" wire:click="deleteSplash('{{ $page->public_id }}')" wire:confirm="Delete this page?">Delete</flux:button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
