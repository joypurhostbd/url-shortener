<x-layouts::app :title="__('Campaign Analytics')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div>
            <a href="{{ route('campaigns.index') }}" wire:navigate class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">&larr; Back to Campaigns</a>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
                <p class="text-xs font-medium text-zinc-500">Grouped Links</p>
                <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">{{ number_format($linkCount) }}</p>
            </div>
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
                <p class="text-xs font-medium text-zinc-500">Aggregated Link Clicks</p>
                <p class="mt-1 text-2xl font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($aggregatedClicks) }}</p>
            </div>
        </div>

        <livewire:analytics::subject-stats
            subject-type="campaign"
            :subject-id="$campaign->id"
            :title="'Campaign Hub & Rotator: ' . $campaign->name"
            :subtitle="'/c/' . $campaign->slug . ' · /r/' . $campaign->slug"
            :export-url="$exportUrl"
        />
    </div>
</x-layouts::app>
