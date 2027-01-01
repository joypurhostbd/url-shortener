@php
    $siteName = (string) settings('general.site_name', config('app.name', 'JoypurHost Shortener'));
    $scheme = app(\Modules\Appearance\Contracts\ThemeResolver::class)->activeScheme()->value;
    $dir = app(\Modules\Localization\Contracts\TranslationManager::class)->currentDirection();
    $htmlClass = $scheme === 'dark' ? 'dark' : '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}" class="{{ $htmlClass }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle ?? $siteName }} — {{ $siteName }}</title>
    @if (! empty($metaDescription))
        <meta name="description" content="{{ $metaDescription }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @includeIf('appearance::partials.head-theme')
</head>
<body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 antialiased flex flex-col">
    <header class="w-full border-b border-zinc-200 dark:border-zinc-800 bg-white/90 dark:bg-zinc-950/90 backdrop-blur">
        <div class="mx-auto max-w-5xl px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold text-base tracking-tight">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-white text-sm font-bold">JH</span>
                <span>{{ $siteName }}</span>
            </a>

            <nav class="flex items-center gap-4 text-sm flex-wrap">
                <a href="{{ route('billing.pricing') }}" class="text-zinc-600 dark:text-zinc-300 hover:text-indigo-600">{{ t_ui('nav_pricing', 'Pricing') }}</a>
                @if (feature_enabled(\Modules\Core\Enums\Feature::Blog))
                    <a href="{{ route('cms.blog.index') }}" class="text-zinc-600 dark:text-zinc-300 hover:text-indigo-600">{{ t_ui('nav_blog', 'Blog') }}</a>
                @endif
                @if (feature_enabled(\Modules\Core\Enums\Feature::HelpCenter))
                    <a href="{{ route('cms.help.index') }}" class="text-zinc-600 dark:text-zinc-300 hover:text-indigo-600">{{ t_ui('nav_help', 'Help Center') }}</a>
                @endif
                @includeIf('localization::partials.switcher')
                @includeIf('appearance::partials.scheme-switcher')
            </nav>
        </div>
    </header>

    <main class="flex-1 mx-auto w-full max-w-5xl px-6 py-12">
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200 dark:border-zinc-800 py-6 text-center text-xs text-zinc-500 dark:text-zinc-400 space-y-2">
        @includeIf('cms::partials.footer-links')
        <p>&copy; {{ date('Y') }} {{ $siteName }} · Powered by JoypurHost</p>
    </footer>
</body>
</html>
