<x-layouts::app :title="__('Edit Bio Page')">
    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
        <livewire:biopage::bio-page-editor :public-id="$publicId" />
    </div>
</x-layouts::app>
