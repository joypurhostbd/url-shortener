<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $splash?->headline ?: ($link->title ?: 'Redirecting...') }} — {{ config('app.name') }}</title>
        @if ($media === null && $countdown > 0)
            <meta http-equiv="refresh" content="{{ $countdown }};url={{ $targetUrl }}">
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        {!! $pixelSnippets !!}
    </head>
    <body class="min-h-screen bg-zinc-950 text-zinc-100 antialiased flex flex-col items-center justify-center p-6">
        <main class="w-full max-w-2xl space-y-6">
            @if ($media !== null)
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900 p-6 space-y-4 shadow-xl">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <span class="inline-flex rounded-full bg-indigo-950 px-2.5 py-0.5 text-xs font-medium text-indigo-300">{{ $media->provider }}</span>
                            <h1 class="mt-1 text-lg font-semibold">{{ $link->title ?: 'Media Preview' }}</h1>
                        </div>
                        <a href="{{ $targetUrl }}" rel="noopener noreferrer" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                            Open on {{ $media->provider }} &rarr;
                        </a>
                    </div>

                    <div class="aspect-video w-full rounded-xl overflow-hidden bg-black">
                        <iframe
                            src="{{ $media->embedUrl }}"
                            class="w-full h-full"
                            allowfullscreen
                            loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin"
                        ></iframe>
                    </div>
                </div>
            @endif

            @if ($splash !== null)
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900 p-8 shadow-xl space-y-5 text-center">
                    <div class="mx-auto h-1.5 w-20 rounded-full" style="background: {{ $splash->brandColor }};"></div>
                    <h1 class="text-2xl font-bold">{{ $splash->headline }}</h1>
                    @if ($splash->message)
                        <p class="text-sm text-zinc-300 max-w-lg mx-auto">{{ $splash->message }}</p>
                    @endif

                    @if ($splash->overlayType?->value === 'coupon' && isset($splash->config['coupon_code']))
                        <div class="inline-flex items-center gap-2 rounded-xl border border-dashed border-amber-400 bg-amber-950/40 px-4 py-2 text-sm font-mono text-amber-200">
                            Code: <strong>{{ $splash->config['coupon_code'] }}</strong>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        @if ($splash->ctaLabel && $splash->ctaUrl)
                            <a href="{{ $splash->ctaUrl }}" rel="noopener noreferrer" class="rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow" style="background: {{ $splash->brandColor }};">
                                {{ $splash->ctaLabel }}
                            </a>
                        @endif
                        <a href="{{ $targetUrl }}" rel="noopener noreferrer" class="rounded-xl border border-zinc-700 px-5 py-2.5 text-sm font-medium text-zinc-200 hover:bg-zinc-800">
                            Continue to Destination &rarr;
                        </a>
                    </div>

                    @if ($countdown > 0 && $media === null)
                        <p class="text-xs text-zinc-500">Redirecting automatically in {{ $countdown }} seconds...</p>
                    @endif
                </div>
            @elseif ($media === null)
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900 p-8 text-center space-y-4">
                    <p class="text-sm text-zinc-300">Redirecting you to your destination...</p>
                    <a href="{{ $targetUrl }}" rel="noopener noreferrer" class="inline-flex rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white">
                        Continue Now
                    </a>
                </div>
            @endif
        </main>

        @if ($media === null && $countdown > 0)
            <script>
                setTimeout(function () {
                    window.location.replace(@js($targetUrl));
                }, {{ $countdown * 1000 }});
            </script>
        @endif
    </body>
</html>
