<x-cms::layout :page-title="$page->meta_title ?: $page->title" :meta-description="$page->meta_description">
    <article class="mx-auto max-w-3xl rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-8 space-y-5">
        <h1 class="text-3xl font-bold tracking-tight">{{ $page->title }}</h1>
        <div class="prose dark:prose-invert max-w-none text-sm leading-relaxed space-y-3">
            {!! $renderedHtml !!}
        </div>
    </article>
</x-cms::layout>
