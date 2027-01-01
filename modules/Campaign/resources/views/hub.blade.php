<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $campaign->name }} — {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased py-12 px-4">
        <main class="mx-auto max-w-2xl space-y-6">
            <div class="text-center space-y-2">
                <span class="inline-flex rounded-full bg-indigo-100 dark:bg-indigo-950 px-3 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300">Campaign Links</span>
                <h1 class="text-3xl font-bold tracking-tight">{{ $campaign->name }}</h1>
                @if ($campaign->description)
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">{{ $campaign->description }}</p>
                @endif
            </div>

            <div class="space-y-3">
                @forelse ($cards as $card)
                    <a
                        href="{{ $card['short_url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="block rounded-xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-5 hover:border-indigo-500 transition shadow-sm"
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div class="min-w-0">
                                <h2 class="font-semibold text-zinc-900 dark:text-white truncate">{{ $card['title'] }}</h2>
                                <p class="text-xs text-indigo-600 dark:text-indigo-400 truncate">{{ $card['short_url'] }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-zinc-500">{{ number_format($card['clicks_count']) }} clicks</span>
                        </div>
                    </a>
                @empty
                    <p class="text-center text-sm text-zinc-500 py-8">No active links in this campaign yet.</p>
                @endforelse
            </div>

            <footer class="pt-6 text-center text-xs text-zinc-500">
                Powered by <a href="{{ route('home') }}" class="underline">{{ config('app.name') }}</a>
            </footer>
        </main>
    </body>
</html>
