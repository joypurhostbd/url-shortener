@php
    /** @var list<array{slug: string, title: string}> $footerPages */
    $footerPages = \Illuminate\Support\Facades\Cache::remember('cms:footer_pages:v2', 300, static function (): array {
        if (! \Illuminate\Support\Facades\Schema::hasTable('cms_pages')) {
            return [];
        }

        return \Modules\Cms\Models\CustomPage::query()
            ->where('is_published', true)
            ->where('show_in_footer', true)
            ->orderBy('sort_order')
            ->get(['slug', 'title'])
            ->map(static fn (\Modules\Cms\Models\CustomPage $page): array => [
                'slug' => (string) $page->slug,
                'title' => (string) $page->title,
            ])
            ->values()
            ->all();
    });
@endphp

@if ($footerPages !== [])
    <div class="flex flex-wrap items-center justify-center gap-4">
        @foreach ($footerPages as $fp)
            <a href="{{ route('cms.pages.show', ['slug' => $fp['slug']]) }}" class="hover:underline">
                {{ $fp['title'] }}
            </a>
        @endforeach
    </div>
@endif
