<div class="space-y-6">
    @if ($flashMessage)
        <div class="rounded-xl border border-emerald-200 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/50 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $flashMessage }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <form wire:submit="createQrCode" class="lg:col-span-2 rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Generate Advanced QR Code</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input wire:model="name" label="QR Name" placeholder="Storefront Poster QR" required />
                <flux:select wire:model.live="type" label="QR Type">
                    @foreach ($qrTypes as $qrType)
                        <option value="{{ $qrType->value }}">{{ $qrType->label() }}</option>
                    @endforeach
                </flux:select>
            </div>

            <div class="space-y-3 border-t border-zinc-200 dark:border-zinc-800 pt-4">
                @if ($type === 'url')
                    <flux:input wire:model.live.debounce.400ms="payload_url" label="Destination URL" type="url" placeholder="https://joypurhost.com" required />
                    <flux:checkbox wire:model="is_dynamic" label="Dynamic QR (track scans and redirect via short URL)" />
                @elseif ($type === 'text')
                    <flux:textarea wire:model.live.debounce.400ms="payload_text" label="Text Content" rows="3" required />
                @elseif ($type === 'email')
                    <flux:input wire:model.live.debounce.400ms="payload_email" label="Recipient Email" type="email" required />
                    <flux:input wire:model="payload_subject" label="Subject" />
                    <flux:textarea wire:model="payload_body" label="Body" rows="2" />
                @elseif ($type === 'sms')
                    <flux:input wire:model.live.debounce.400ms="payload_phone" label="Phone Number" placeholder="+8801XXXXXXXXX" required />
                    <flux:textarea wire:model="payload_message" label="Message" rows="2" />
                @elseif ($type === 'phone')
                    <flux:input wire:model.live.debounce.400ms="payload_phone" label="Phone Number" placeholder="+8801XXXXXXXXX" required />
                @elseif ($type === 'wifi')
                    <div class="grid gap-3 sm:grid-cols-3">
                        <flux:input wire:model.live.debounce.400ms="payload_ssid" label="Network SSID" required />
                        <flux:input wire:model="payload_wifi_password" label="Password" type="password" />
                        <flux:select wire:model="payload_encryption" label="Encryption">
                            <option value="WPA">WPA/WPA2</option>
                            <option value="WEP">WEP</option>
                            <option value="nopass">Open</option>
                        </flux:select>
                    </div>
                @elseif ($type === 'vcard')
                    <div class="grid gap-3 sm:grid-cols-2">
                        <flux:input wire:model.live.debounce.400ms="payload_first_name" label="First Name" required />
                        <flux:input wire:model="payload_last_name" label="Last Name" />
                        <flux:input wire:model="payload_organization" label="Organization" />
                        <flux:input wire:model="payload_phone" label="Phone" />
                        <flux:input wire:model="payload_email" label="Email" type="email" />
                        <flux:input wire:model="payload_url" label="Website" type="url" />
                    </div>
                @elseif ($type === 'geo')
                    <div class="grid gap-3 sm:grid-cols-2">
                        <flux:input wire:model.live.debounce.400ms="payload_latitude" label="Latitude" placeholder="23.8103" required />
                        <flux:input wire:model.live.debounce.400ms="payload_longitude" label="Longitude" placeholder="90.4125" required />
                    </div>
                @elseif ($type === 'event')
                    <div class="grid gap-3 sm:grid-cols-2">
                        <flux:input wire:model.live.debounce.400ms="payload_summary" label="Event Title" required />
                        <flux:input wire:model="payload_location" label="Location" />
                        <flux:input wire:model="payload_start" label="Start (YYYYMMDDTHHMMSSZ)" placeholder="20270201T100000Z" required />
                        <flux:input wire:model="payload_end" label="End (YYYYMMDDTHHMMSSZ)" placeholder="20270201T120000Z" />
                    </div>
                @endif

                @error('payload')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                @error('payload_url')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-3 border-t border-zinc-200 dark:border-zinc-800 pt-4">
                <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-300 mb-1">Foreground Color</label>
                    <input type="color" wire:model.live="foreground_color" class="h-10 w-full rounded-lg border border-zinc-300 dark:border-zinc-700 cursor-pointer" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-300 mb-1">Background Color</label>
                    <input type="color" wire:model.live="background_color" class="h-10 w-full rounded-lg border border-zinc-300 dark:border-zinc-700 cursor-pointer" />
                </div>
                <flux:select wire:model.live="block_shape" label="Block Shape">
                    @foreach ($blockShapes as $shape)
                        <option value="{{ $shape->value }}">{{ $shape->label() }}</option>
                    @endforeach
                </flux:select>
                <flux:input wire:model.live="label_text" label="Bottom Label (optional)" placeholder="Scan Me" />
                <flux:input wire:model="size" label="Export Size (px)" type="number" min="128" max="1024" />
                <div>
                    <label class="block text-xs font-medium text-zinc-600 dark:text-zinc-300 mb-1">Center Logo (PNG/JPG/WebP, max 512KB)</label>
                    <input type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="block w-full text-xs text-zinc-500" />
                    @error('logo')
                        <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-between pt-2">
                <flux:checkbox wire:model="is_public" label="Allow public sharing link" />
                <flux:button type="submit" variant="primary">Save QR Code</flux:button>
            </div>
        </form>

        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 flex flex-col items-center justify-center gap-4">
            <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">Live Preview</h3>
            <div class="w-56 h-56 flex items-center justify-center rounded-xl border border-zinc-200 dark:border-zinc-800 p-3 bg-white overflow-hidden [&>svg]:w-full [&>svg]:h-full">
                {!! $previewSvg !!}
            </div>
            <p class="text-xs text-zinc-500 dark:text-zinc-400 text-center">Colors, shape, and label update in real time.</p>
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Your QR Codes</h2>

        @if ($qrCodes->isEmpty())
            <p class="py-8 text-center text-sm text-zinc-500 dark:text-zinc-400">No QR codes yet. Generate your first QR code above.</p>
        @else
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($qrCodes as $qr)
                    <div class="py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-semibold text-zinc-900 dark:text-white">{{ $qr->name }}</span>
                                <span class="rounded-full bg-indigo-100 dark:bg-indigo-950 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:text-indigo-300">{{ $qr->type->label() }}</span>
                                @if ($qr->is_dynamic)
                                    <span class="rounded-full bg-emerald-100 dark:bg-emerald-950 px-2 py-0.5 text-xs font-medium text-emerald-700 dark:text-emerald-300">Dynamic</span>
                                @endif
                            </div>
                            <a href="{{ route('qr.scan', ['publicId' => $qr->public_id]) }}" target="_blank" rel="noopener noreferrer" class="text-xs text-indigo-600 dark:text-indigo-400 hover:underline block truncate">
                                {{ route('qr.scan', ['publicId' => $qr->public_id]) }}
                            </a>
                        </div>

                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <span class="text-xs font-medium text-zinc-600 dark:text-zinc-300 px-2">{{ number_format($qr->scans_count) }} scans</span>
                            <flux:button size="sm" variant="ghost" :href="route('qr.analytics', ['publicId' => $qr->public_id])" wire:navigate>Stats</flux:button>
                            <a href="{{ route('qr.download', ['publicId' => $qr->public_id, 'format' => 'svg']) }}" class="rounded-lg border border-zinc-300 dark:border-zinc-700 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800">SVG</a>
                            <a href="{{ route('qr.download', ['publicId' => $qr->public_id, 'format' => 'png']) }}" class="rounded-lg border border-zinc-300 dark:border-zinc-700 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800">PNG</a>
                            <flux:button type="button" size="sm" variant="danger" wire:click="deleteQrCode('{{ $qr->public_id }}')" wire:confirm="Delete this QR code?">Delete</flux:button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-4">{{ $qrCodes->links() }}</div>
        @endif
    </div>
</div>
