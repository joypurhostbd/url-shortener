<x-cms::layout :page-title="$article->question">
    <div class="mx-auto max-w-3xl space-y-6">
        <a href="{{ route('cms.help.index') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">← Back to Help Center</a>

        @if (session('help_feedback'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('help_feedback') }}
            </div>
        @endif

        <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-8 space-y-5">
            <span class="text-xs font-semibold uppercase text-indigo-600 dark:text-indigo-400">{{ $article->category->name }}</span>
            <h1 class="text-2xl font-bold tracking-tight">{{ $article->question }}</h1>

            <div class="prose dark:prose-invert max-w-none text-sm leading-relaxed space-y-3">
                {!! $renderedHtml !!}
            </div>

            <div class="pt-6 border-t border-zinc-200 dark:border-zinc-800 flex items-center justify-between gap-4">
                <span class="text-xs text-zinc-500">Was this article helpful?</span>
                <div class="flex gap-2">
                    <form method="POST" action="{{ route('cms.help.feedback', ['slug' => $article->slug]) }}">
                        @csrf
                        <input type="hidden" name="helpful" value="yes" />
                        <button type="submit" class="rounded-lg border border-zinc-300 dark:border-zinc-700 px-3 py-1.5 text-xs font-medium hover:bg-emerald-50 dark:hover:bg-emerald-950">
                            Yes ({{ $article->helpful_yes }})
                        </button>
                    </form>
                    <form method="POST" action="{{ route('cms.help.feedback', ['slug' => $article->slug]) }}">
                        @csrf
                        <input type="hidden" name="helpful" value="no" />
                        <button type="submit" class="rounded-lg border border-zinc-300 dark:border-zinc-700 px-3 py-1.5 text-xs font-medium hover:bg-rose-50 dark:hover:bg-rose-950">
                            No ({{ $article->helpful_no }})
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-cms::layout>
