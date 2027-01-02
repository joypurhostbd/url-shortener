<x-cms::layout :page-title="__('Help Center & FAQ')">
    <div class="space-y-8">
        <div class="text-center max-w-2xl mx-auto space-y-4">
            <h1 class="text-3xl font-bold tracking-tight">{{ __('Help Center & Knowledge Base') }}</h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Find answers about short links, custom domains, API keys, billing, and integrations.') }}</p>

            <form method="GET" action="{{ route('cms.help.index') }}" class="flex gap-2">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="{{ __('Search help articles (e.g. DNS, API, bKash)...') }}"
                    class="flex-1 rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-4 py-2.5 text-sm"
                />
                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-indigo-700">
                    {{ __('Search') }}
                </button>
            </form>
        </div>

        @if ($search !== '')
            <div class="space-y-3">
                <h2 class="text-base font-semibold">{{ __('Search Results for ":query" (:count)', ['query' => $search, 'count' => $results->count()]) }}</h2>
                @if ($results->isEmpty())
                    <p class="text-sm text-zinc-500">{{ __('No matching articles found.') }}</p>
                @else
                    <div class="space-y-2">
                        @foreach ($results as $article)
                            <a href="{{ route('cms.help.show', ['slug' => $article->slug]) }}" class="block rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-4 hover:border-indigo-400">
                                <p class="font-medium text-zinc-900 dark:text-white">{{ $article->question }}</p>
                                <p class="text-xs text-zinc-500 mt-1">{{ $article->category->name }}</p>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($categories as $category)
                    <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-3">
                        <h2 class="text-lg font-semibold">{{ $category->name }}</h2>
                        @if ($category->description)
                            <p class="text-xs text-zinc-500">{{ $category->description }}</p>
                        @endif
                        <ul class="space-y-2 pt-2 border-t border-zinc-100 dark:border-zinc-800 text-sm">
                            @foreach ($category->articles as $article)
                                <li>
                                    <a href="{{ route('cms.help.show', ['slug' => $article->slug]) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                        {{ $article->question }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-cms::layout>
