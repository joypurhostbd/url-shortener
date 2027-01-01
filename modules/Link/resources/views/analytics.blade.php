<x-layouts::app :title="__('Link Analytics')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div>
            <a href="{{ route('links.index') }}" wire:navigate class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">&larr; Back to Short Links</a>
        </div>

        <livewire:analytics::subject-stats
            subject-type="link"
            :subject-id="$link->id"
            :title="$link->title ?: ('Analytics: /' . $link->slug)"
            :subtitle="$shortUrl . ' → ' . $link->original_url"
            :export-url="$exportUrl"
        />
    </div>
</x-layouts::app>
