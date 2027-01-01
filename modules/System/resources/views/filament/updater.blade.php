<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-wide text-gray-500">Installed Version</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">v{{ $this->currentVersion }}</p>
                    <p class="text-xs text-gray-500 mt-1">
                        Status: {{ $this->isConfigured ? 'Ed25519 verification active (Super Admin only)' : 'Disabled (fail-closed — set UPDATE_PUBLIC_KEY & UPDATE_CHANNEL_URL in .env)' }}
                    </p>
                </div>

                <div class="flex gap-2">
                    <x-filament::button wire:click="checkUpdates" :disabled="! $this->isConfigured">
                        Check for Signed Updates
                    </x-filament::button>
                </div>
            </div>

            @if ($statusMessage)
                <p class="text-sm text-amber-700 dark:text-amber-300">{{ $statusMessage }}</p>
            @endif

            @if ($availableManifest)
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 dark:bg-emerald-950/40 p-4 space-y-2">
                    <p class="font-semibold text-emerald-900 dark:text-emerald-200">Verified Release v{{ $availableManifest['version'] }}</p>
                    <p class="text-xs font-mono text-emerald-700 dark:text-emerald-300">SHA-256: {{ $availableManifest['sha256'] }}</p>
                    @if (! empty($availableManifest['release_notes']))
                        <p class="text-sm text-emerald-800 dark:text-emerald-200">{{ $availableManifest['release_notes'] }}</p>
                    @endif
                    <x-filament::button color="success" wire:click="applyUpdate" wire:confirm="Apply verified update v{{ $availableManifest['version'] }}? A pre-update backup will be created automatically.">
                        Apply Verified Update
                    </x-filament::button>
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-6 space-y-3">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">Update Audit History</h3>
            @if ($this->recentLogs->isEmpty())
                <p class="text-sm text-gray-500">No update attempts recorded yet.</p>
            @else
                <div class="divide-y divide-gray-200 dark:divide-gray-800 text-sm">
                    @foreach ($this->recentLogs as $log)
                        <div class="py-3 flex items-center justify-between gap-4">
                            <div>
                                <p class="font-medium text-gray-900 dark:text-white">v{{ $log->from_version }} → v{{ $log->to_version }}</p>
                                @if ($log->error_message)
                                    <p class="text-xs text-rose-600">{{ $log->error_message }}</p>
                                @endif
                            </div>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold bg-gray-100 dark:bg-gray-800">
                                {{ $log->status->label() }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
