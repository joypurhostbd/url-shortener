<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $page->seo_title ?: $page->title }} — {{ config('app.name') }}</title>
        @if ($page->seo_description || $page->bio)
            <meta name="description" content="{{ $page->seo_description ?: $page->bio }}">
            <meta property="og:description" content="{{ $page->seo_description ?: $page->bio }}">
        @endif
        <meta property="og:title" content="{{ $page->seo_title ?: $page->title }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen antialiased flex flex-col items-center px-4 py-12" style="background: {{ $theme->backgroundCss() }}; color: {{ $theme->textColor }};">
        <main class="w-full max-w-lg flex flex-col items-center text-center space-y-5">
            @if ($page->avatar_path)
                <img
                    src="{{ Storage::disk(config('biopage.avatar_disk', 'public'))->url($page->avatar_path) }}"
                    alt="{{ $page->title }}"
                    class="w-24 h-24 rounded-full object-cover border-2 border-white/30 shadow-lg"
                />
            @else
                <div class="w-24 h-24 rounded-full bg-white/15 flex items-center justify-center text-2xl font-bold shadow-lg">
                    {{ strtoupper(substr($page->title, 0, 2)) }}
                </div>
            @endif

            <div class="space-y-2">
                <h1 class="text-2xl font-bold tracking-tight">{{ $page->title }}</h1>
                @if ($page->bio)
                    <p class="text-sm opacity-85 max-w-md">{{ $page->bio }}</p>
                @endif
            </div>

            <div class="w-full space-y-3 pt-2">
                @foreach ($page->blocks as $block)
                    @if ($block->type->value === 'link' || $block->type->value === 'social')
                        <a
                            href="{{ route('bio.outbound', ['slug' => $page->slug, 'blockPublicId' => $block->public_id]) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="block w-full px-5 py-3.5 text-sm font-semibold shadow-sm hover:opacity-95 transition"
                            style="background: {{ $theme->buttonColor }}; color: {{ $theme->buttonTextColor }}; border-radius: {{ $theme->buttonStyle->radiusCss() }};"
                        >
                            {{ $block->data['label'] ?? 'Visit Link' }}
                        </a>
                    @elseif ($block->type->value === 'heading')
                        <h2 class="pt-3 text-xs font-bold uppercase tracking-widest opacity-80">{{ $block->data['text'] ?? '' }}</h2>
                    @elseif ($block->type->value === 'text')
                        <p class="text-sm opacity-90 leading-relaxed">{{ $block->data['content'] ?? '' }}</p>
                    @elseif ($block->type->value === 'image' && isset($block->data['url']))
                        <img src="{{ $block->data['url'] }}" alt="{{ $block->data['alt'] ?? '' }}" class="w-full rounded-xl object-cover shadow" />
                    @elseif ($block->type->value === 'video' && $block->safeVideoEmbedUrl())
                        <div class="w-full aspect-video rounded-xl overflow-hidden shadow">
                            <iframe
                                src="{{ $block->safeVideoEmbedUrl() }}"
                                class="w-full h-full"
                                loading="lazy"
                                allowfullscreen
                                referrerpolicy="strict-origin-when-cross-origin"
                            ></iframe>
                        </div>
                    @elseif ($block->type->value === 'contact')
                        @php
                            $val = trim((string) ($block->data['contact_value'] ?? ''));
                            $href = str_contains($val, '@') ? 'mailto:' . $val : 'tel:' . preg_replace('/[^+0-9]/', '', $val);
                        @endphp
                        @if ($val !== '')
                            <a
                                href="{{ $href }}"
                                class="block w-full px-5 py-3.5 text-sm font-semibold shadow-sm hover:opacity-95 transition"
                                style="background: {{ $theme->buttonColor }}; color: {{ $theme->buttonTextColor }}; border-radius: {{ $theme->buttonStyle->radiusCss() }};"
                            >
                                {{ $block->data['label'] ?? $val }}
                            </a>
                        @endif
                    @elseif ($block->type->value === 'divider')
                        <hr class="border-white/20 my-3" />
                    @endif
                @endforeach
            </div>
        </main>

        <footer class="mt-auto pt-12 text-xs opacity-60">
            Powered by <a href="{{ route('home') }}" class="underline">{{ config('app.name') }}</a>
        </footer>
    </body>
</html>
