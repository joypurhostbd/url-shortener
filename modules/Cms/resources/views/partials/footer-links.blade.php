@php
    $footerPages = \Illuminate\Support\Facades\Schema::hasTable('cms_pages')
        ? \Modules\Cms\Models\CustomPage::query()
            ->where('is_published', true)
            ->where('show_in_footer', true)
            ->orderBy('sort_order')
            ->get(['slug', 'title'])
        : collect();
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
