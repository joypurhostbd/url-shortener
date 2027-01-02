@props([
    'title' => null,
    'metaDescription' => null,
    'maxWidth' => 'max-w-5xl',
    'mainClass' => 'py-12',
    'livewire' => false,
])

@php
    $siteName = (string) settings('general.site_name', config('app.name', 'JoypurHost Shortener'));
    $documentTitle = filled($title) ? "{$title} — {$siteName}" : $siteName;
    $registrationOpen = ! feature_enabled(\Modules\Core\Enums\Feature::PrivateMode)
        && feature_enabled(\Modules\Core\Enums\Feature::Registration);

    $themeResolver = app(\Modules\Appearance\Contracts\ThemeResolver::class);
    $activeTheme = $themeResolver->activeTheme();
    $scheme = $themeResolver->activeScheme()->value;
    $dir = app(\Modules\Localization\Contracts\TranslationManager::class)->currentDirection();
    $htmlClass = $scheme === 'dark' ? 'dark' : '';

    $navLinks = [];
    if (Route::has('billing.pricing')) {
        $navLinks[] = [
            'label' => t_ui('nav_pricing', 'Pricing'),
            'href' => route('billing.pricing'),
            'active' => request()->routeIs('billing.pricing'),
        ];
    }
    if (feature_enabled(\Modules\Core\Enums\Feature::Blog) && Route::has('cms.blog.index')) {
        $navLinks[] = [
            'label' => t_ui('nav_blog', 'Blog'),
            'href' => route('cms.blog.index'),
            'active' => request()->routeIs('cms.blog.*'),
        ];
    }
    if (feature_enabled(\Modules\Core\Enums\Feature::HelpCenter) && Route::has('cms.help.index')) {
        $navLinks[] = [
            'label' => t_ui('nav_help', 'Help Center'),
            'href' => route('cms.help.index'),
            'active' => request()->routeIs('cms.help.*'),
        ];
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}" class="{{ $htmlClass }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documentTitle }}</title>
    @if (filled($metaDescription))
        <meta name="description" content="{{ $metaDescription }}">
    @endif
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($livewire)
        @livewireStyles
    @endif
    @includeIf('appearance::partials.head-theme')
</head>
<body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased flex flex-col">
    @if ($activeTheme->headerHtml !== '')
        <div class="w-full bg-indigo-600 text-white text-center text-xs py-2 px-4">
            {!! $activeTheme->headerHtml !!}
        </div>
    @endif

    <header class="sticky top-0 z-40 w-full border-b border-zinc-200 dark:border-zinc-800 bg-white/90 dark:bg-zinc-950/90 backdrop-blur">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 font-semibold text-base tracking-tight text-zinc-900 dark:text-white shrink-0">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-indigo-600 text-white shadow-xs">
                    <x-app-logo-icon class="size-4.5" />
                </span>
                <span class="whitespace-nowrap">{{ $siteName }}</span>
            </a>

            {{-- Desktop Navigation --}}
            <nav class="hidden lg:flex items-center gap-6 text-sm" aria-label="Main navigation">
                @foreach ($navLinks as $item)
                    <a
                        href="{{ $item['href'] }}"
                        class="{{ $item['active'] ? 'font-semibold text-indigo-600 dark:text-indigo-400' : 'font-medium text-zinc-600 dark:text-zinc-300 hover:text-indigo-600 dark:hover:text-indigo-400' }} transition whitespace-nowrap"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            {{-- Desktop Controls & Auth Actions --}}
            <div class="hidden lg:flex items-center gap-3 text-sm shrink-0">
                @includeIf('localization::partials.switcher')
                @includeIf('appearance::partials.scheme-switcher')

                @if (Route::has('login'))
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-500 transition whitespace-nowrap">
                            {{ t_ui('nav_dashboard', 'Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg px-3.5 py-2 font-medium text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-900 transition whitespace-nowrap">
                            {{ t_ui('nav_login', 'Log in') }}
                        </a>
                        @if ($registrationOpen && Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-lg bg-zinc-900 dark:bg-zinc-100 px-4 py-2 font-medium text-white dark:text-zinc-900 hover:opacity-90 transition whitespace-nowrap">
                                {{ t_ui('nav_get_started', 'Get Started') }}
                            </a>
                        @endif
                    @endauth
                @endif
            </div>

            {{-- Mobile Hamburger Toggle --}}
            <button
                type="button"
                id="public-mobile-menu-btn"
                aria-expanded="false"
                aria-controls="public-mobile-menu"
                aria-label="Toggle navigation menu"
                class="lg:hidden inline-flex items-center justify-center rounded-lg border border-zinc-200 dark:border-zinc-800 p-2 text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-900 transition cursor-pointer"
            >
                <svg id="public-menu-icon-open" class="size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                <svg id="public-menu-icon-close" class="hidden size-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Mobile Navigation Drawer --}}
        <div id="public-mobile-menu" class="hidden lg:hidden border-t border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-950">
            <div class="mx-auto max-w-6xl px-4 py-4 space-y-4">
                @if ($navLinks !== [])
                    <nav class="flex flex-col gap-1" aria-label="Mobile navigation">
                        @foreach ($navLinks as $item)
                            <a
                                href="{{ $item['href'] }}"
                                class="rounded-lg px-3 py-2.5 text-sm font-medium transition {{ $item['active'] ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-semibold' : 'text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-900' }}"
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                @endif

                <div class="border-t border-zinc-200 dark:border-zinc-800 pt-3 flex flex-wrap items-center justify-between gap-3">
                    @includeIf('localization::partials.switcher')
                    @includeIf('appearance::partials.scheme-switcher')
                </div>

                @if (Route::has('login'))
                    <div class="border-t border-zinc-200 dark:border-zinc-800 pt-3 grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
                        @auth
                            <a href="{{ route('dashboard') }}" class="sm:col-span-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-center font-medium text-white hover:bg-indigo-500 transition">
                                {{ t_ui('nav_dashboard', 'Dashboard') }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-lg border border-zinc-300 dark:border-zinc-700 px-4 py-2.5 text-center font-medium text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-900 transition">
                                {{ t_ui('nav_login', 'Log in') }}
                            </a>
                            @if ($registrationOpen && Route::has('register'))
                                <a href="{{ route('register') }}" class="rounded-lg bg-zinc-900 dark:bg-zinc-100 px-4 py-2.5 text-center font-medium text-white dark:text-zinc-900 hover:opacity-90 transition">
                                    {{ t_ui('nav_get_started', 'Get Started') }}
                                </a>
                            @endif
                        @endauth
                    </div>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-1 mx-auto w-full {{ $maxWidth }} px-4 sm:px-6 {{ $mainClass }}">
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200 dark:border-zinc-800 py-6 px-4 text-center text-xs text-zinc-500 dark:text-zinc-400 space-y-2">
        @includeIf('cms::partials.footer-links')
        @if ($activeTheme->footerHtml !== '')
            <div>{!! $activeTheme->footerHtml !!}</div>
        @endif
        <p>&copy; {{ date('Y') }} {{ $siteName }} · Powered by JoypurHost</p>
    </footer>

    @if ($livewire)
        @livewireScripts
    @endif
</body>
</html>
