<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $qrCode->name }} — {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 flex items-center justify-center p-6">
        <div class="w-full max-w-md rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-8 shadow-sm text-center space-y-5">
            <div>
                <span class="inline-flex rounded-full bg-indigo-50 dark:bg-indigo-950 px-3 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300">
                    {{ $qrCode->type->label() }}
                </span>
                <h1 class="mt-2 text-2xl font-semibold">{{ $qrCode->name }}</h1>
            </div>

            <div class="mx-auto w-64 h-64 rounded-xl border border-zinc-200 dark:border-zinc-800 p-3 bg-white flex items-center justify-center [&>svg]:w-full [&>svg]:h-full">
                {!! $svg !!}
            </div>

            <div class="flex items-center justify-center gap-3">
                <a href="{{ route('qr.download', ['publicId' => $qrCode->public_id, 'format' => 'svg']) }}" class="rounded-lg bg-zinc-900 dark:bg-zinc-100 px-4 py-2 text-xs font-semibold text-white dark:text-zinc-900 hover:opacity-90">
                    Download SVG
                </a>
                <a href="{{ route('qr.download', ['publicId' => $qrCode->public_id, 'format' => 'png']) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-500">
                    Download PNG
                </a>
            </div>
        </div>
    </body>
</html>
