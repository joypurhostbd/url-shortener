@php
    $languages = app(\Modules\Localization\Contracts\TranslationManager::class)->activeLanguages();
    $currentLocale = app()->getLocale();
@endphp

@if (count($languages) > 1)
    <div class="inline-flex items-center gap-1 rounded-lg border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-0.5 text-xs">
        @foreach ($languages as $lang)
            <a
                href="{{ route('localization.switch', ['code' => $lang->code]) }}"
                class="rounded-md px-2 py-1 font-medium transition {{ $currentLocale === $lang->code ? 'bg-indigo-600 text-white' : 'text-zinc-600 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800' }}"
                title="{{ $lang->name }}"
            >
                {{ $lang->nativeName }}
            </a>
        @endforeach
    </div>
@endif
