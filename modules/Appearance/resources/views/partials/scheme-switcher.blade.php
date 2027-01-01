@php
    $activeScheme = app(\Modules\Appearance\Contracts\ThemeResolver::class)->activeScheme()->value;
@endphp

<div class="inline-flex items-center gap-0.5 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-0.5 text-xs" aria-label="Color Scheme">
    @foreach (['default' => 'Auto', 'light' => 'Light', 'dark' => 'Dark'] as $key => $label)
        <a
            href="{{ route('appearance.scheme', ['scheme' => $key]) }}"
            class="rounded-md px-2 py-1 font-medium transition {{ $activeScheme === $key ? 'bg-indigo-600 text-white' : 'text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}"
        >
            {{ $label }}
        </a>
    @endforeach
</div>
