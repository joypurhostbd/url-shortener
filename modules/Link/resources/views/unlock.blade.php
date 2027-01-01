<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Protected Link — {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-zinc-50 dark:bg-zinc-950 text-zinc-900 dark:text-zinc-100 flex items-center justify-center p-6">
        <div class="w-full max-w-md rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-8 shadow-sm space-y-6">
            <div class="space-y-2 text-center">
                <h1 class="text-2xl font-semibold tracking-tight">Password Protected Link</h1>
                <p class="text-sm text-zinc-600 dark:text-zinc-400">
                    {{ $title ? $title . ' — ' : '' }}Enter the password to continue to the destination URL.
                </p>
            </div>

            <form method="POST" action="{{ route('link.unlock.store', ['publicId' => $publicId]) }}" class="space-y-4">
                @csrf

                <div class="space-y-1.5">
                    <label for="password" class="block text-sm font-medium">Password</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autofocus
                        class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                    @error('password')
                        <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-indigo-500 transition cursor-pointer"
                >
                    Unlock & Continue
                </button>
            </form>
        </div>
    </body>
</html>
