@php
    $viewer = auth()->user();
    $adSlot = app(\Modules\Appearance\Contracts\ThemeResolver::class)->resolveAdSlot($placement ?? 'home_top', $viewer instanceof \App\Models\User ? $viewer : null);
@endphp

@if ($adSlot !== null)
    <div class="my-4 rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-3 text-center">
        @if ($adSlot->imageUrl && $adSlot->targetUrl)
            <a href="{{ $adSlot->targetUrl }}" target="_blank" rel="noopener noreferrer sponsored" class="inline-block">
                <img src="{{ $adSlot->imageUrl }}" alt="{{ $adSlot->altText ?? $adSlot->name }}" class="mx-auto max-h-28 rounded-lg object-contain" />
            </a>
        @elseif ($adSlot->htmlSnippet !== '')
            <div class="text-sm">{!! $adSlot->htmlSnippet !!}</div>
        @endif
    </div>
@endif
