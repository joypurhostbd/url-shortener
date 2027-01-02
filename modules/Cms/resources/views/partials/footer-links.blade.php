@php
    $footerPages = \Illuminate\Support\Facades\Cache::remember('cms:footer_pages', 300, static function () {
        if (! \Illuminate\Support\Facades\Schema::hasTable('cms_pages')) {
            return collect();
        }

        return \Modules\Cms\Models\CustomPage::query()
            ->where('is_published', true)
            ->where('show_in_footer', true)
            ->orderBy('sort_order')
            ->get(['slug', 'title']);
    });
@endphp

@if ($footerPages->isNotEmpty())
    <div class="flex flex-wrap items-center justify-center gap-4">
        @foreach ($footerPages as $fp)
            <a href="{{ route('cms.pages.show', ['slug' => $fp->slug]) }}" class="hover:underline">
                {{ $fp->title }}
            </a>
        @endforeach
    </div>
@endif
