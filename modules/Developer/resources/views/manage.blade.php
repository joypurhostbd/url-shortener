<x-layouts::app title="Developer API">
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold text-zinc-900 dark:text-white">Developer REST API v1</h1>
                <p class="text-sm text-zinc-500 dark:text-zinc-400">Create Sanctum Bearer API tokens to automate short links, analytics, and Zapier hooks.</p>
            </div>
            <flux:button variant="ghost" href="{{ route('developer.openapi') }}" target="_blank">OpenAPI 3.1 JSON</flux:button>
        </div>

        <livewire:developer::api-key-manager />
    </div>
</x-layouts::app>
