<x-cms::layout :page-title="$post->meta_title ?: $post->title" :meta-description="$post->meta_description ?: $post->excerpt">
    <article class="mx-auto max-w-3xl space-y-6">
        <a href="{{ route('cms.blog.index') }}" class="text-xs font-medium text-indigo-600 dark:text-indigo-400 hover:underline">← Back to Blog</a>

        <header class="space-y-3">
            @if ($post->category)
                <span class="inline-flex rounded-full bg-indigo-100 dark:bg-indigo-950 px-3 py-1 text-xs font-semibold text-indigo-700 dark:text-indigo-300">
                    {{ $post->category->name }}
                </span>
            @endif
            <h1 class="text-3xl sm:text-4xl font-bold tracking-tight">{{ $post->title }}</h1>
            <p class="text-xs text-zinc-500">
                Published {{ $post->published_at?->format('M d, Y') }} · {{ number_format($post->views_count + 1) }} views
            </p>
        </header>

        @includeIf('appearance::partials.ad-slot', ['placement' => 'blog_sidebar'])

        <div class="prose dark:prose-invert max-w-none rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-8 space-y-4 text-sm leading-relaxed">
            {!! $renderedHtml !!}
        </div>
    </article>
</x-cms::layout>
