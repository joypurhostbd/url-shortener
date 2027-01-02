<x-cms::layout :page-title="$activeCategory ? $activeCategory->name.' — '.__('Blog') : __('Blog')">
    <div class="space-y-8">
        <div class="space-y-2">
            <h1 class="text-3xl font-bold tracking-tight">{{ $activeCategory ? $activeCategory->name : __('Blog & Product Updates') }}</h1>
            <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ __('Guides, releases, and link-management best practices from JoypurHost.') }}</p>
        </div>

        @if ($categories->isNotEmpty())
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('cms.blog.index') }}" class="rounded-full px-3 py-1.5 font-medium {{ $activeCategory === null ? 'bg-indigo-600 text-white' : 'bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300' }}">
                    {{ __('All Posts') }}
                </a>
                @foreach ($categories as $cat)
                    <a href="{{ route('cms.blog.category', ['categorySlug' => $cat->slug]) }}" class="rounded-full px-3 py-1.5 font-medium {{ $activeCategory?->id === $cat->id ? 'bg-indigo-600 text-white' : 'bg-zinc-200 dark:bg-zinc-800 text-zinc-700 dark:text-zinc-300' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($posts->isEmpty())
            <p class="rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-8 text-center text-sm text-zinc-500">
                {{ __('No published articles yet.') }}
            </p>
        @else
            <div class="grid gap-6 md:grid-cols-2">
                @foreach ($posts as $post)
                    <article class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 flex flex-col justify-between space-y-4">
                        <div class="space-y-2">
                            @if ($post->category)
                                <span class="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-400">{{ $post->category->name }}</span>
                            @endif
                            <h2 class="text-xl font-semibold">
                                <a href="{{ route('cms.blog.show', ['slug' => $post->slug]) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400">
                                    {{ $post->title }}
                                </a>
                            </h2>
                            @if ($post->excerpt)
                                <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $post->excerpt }}</p>
                            @endif
                        </div>

                        <div class="flex items-center justify-between text-xs text-zinc-500 pt-2 border-t border-zinc-100 dark:border-zinc-800">
                            <span>{{ $post->published_at?->format('M d, Y') }}</span>
                            <a href="{{ route('cms.blog.show', ['slug' => $post->slug]) }}" class="font-medium text-indigo-600 dark:text-indigo-400 hover:underline">{{ __('Read more →') }}</a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>{{ $posts->links() }}</div>
        @endif
    </div>
</x-cms::layout>
