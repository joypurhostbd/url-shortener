@php
    $siteName = (string) settings('general.site_name', config('app.name', 'JoypurHost Shortener'));
    $registrationOpen = ! feature_enabled(\Modules\Core\Enums\Feature::PrivateMode)
        && feature_enabled(\Modules\Core\Enums\Feature::Registration);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $siteName }}</title>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased flex flex-col">
        <header class="w-full border-b border-zinc-200 dark:border-zinc-800 bg-white/80 dark:bg-zinc-950/80 backdrop-blur">
            <div class="mx-auto max-w-5xl px-6 h-16 flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold text-base tracking-tight">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm font-bold">JH</span>
                    <span>{{ $siteName }}</span>
                </a>

                @if (Route::has('login'))
                    <nav class="flex items-center gap-3 text-sm">
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-500 transition">
                                Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-lg px-3.5 py-2 font-medium text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-900 transition">
                                Log in
                            </a>
                            @if ($registrationOpen && Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-lg bg-zinc-900 dark:bg-zinc-100 px-4 py-2 font-medium text-white dark:text-zinc-900 hover:opacity-90 transition">
                                    Get Started
                                </a>
                            @endif
                        @endauth
                    </nav>
                @endif
            </div>
        </header>

        <main class="flex-1 mx-auto w-full max-w-3xl px-6 py-14 sm:py-20 space-y-10">
            <div class="text-center space-y-3">
                <span class="inline-flex items-center rounded-full border border-indigo-200 dark:border-indigo-900 bg-indigo-50 dark:bg-indigo-950/60 px-3 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300">
                    JoypurHost Infrastructure · Fast &amp; Secure Short Links
                </span>
                <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-zinc-900 dark:text-white">
                    Shorten, protect, and manage every link
                </h1>
                <p class="text-sm sm:text-base text-zinc-600 dark:text-zinc-400 max-w-xl mx-auto">
                    Create clean short links with custom aliases, password protection, expiration rules, and enterprise-grade moderation.
                </p>
            </div>

            <livewire:link::guest-shortener />
        </main>

        <footer class="border-t border-zinc-200 dark:border-zinc-800 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400">
            &copy; {{ date('Y') }} {{ $siteName }} · Powered by JoypurHost
        </footer>

        @livewireScripts
    </body>
</html>
