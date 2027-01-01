<x-layouts::app :title="__('Bio Page Analytics')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <div>
            <a href="{{ route('bio.index') }}" wire:navigate class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">&larr; Back to Bio Pages</a>
        </div>

        <livewire:analytics::subject-stats
            subject-type="bio"
            :subject-id="$page->id"
            :title="'Bio Analytics: @' . $page->slug"
            :subtitle="$page->title . ' · ' . route('bio.public', ['slug' => $page->slug])"
            :export-url="$exportUrl"
        />
    </div>
</x-layouts::app>
