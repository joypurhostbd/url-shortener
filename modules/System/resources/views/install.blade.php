<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install — {{ $appName }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased py-12 px-4">
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="text-center space-y-2">
            <span class="inline-flex rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700">Web Installer</span>
            <h1 class="text-3xl font-bold tracking-tight">Install {{ $appName }}</h1>
            <p class="text-sm text-zinc-600">Verify server requirements, initialize the pre-configured database, and create your Super Admin account.</p>
        </div>

        <div class="rounded-2xl border border-zinc-200 bg-white p-6 space-y-3">
            <h2 class="text-base font-semibold">1. Server &amp; PHP Requirements</h2>
            <ul class="divide-y divide-zinc-100 text-sm">
                @foreach ($checks as $check)
                    <li class="py-2 flex items-center justify-between gap-3">
                        <span>{{ $check->name }} <span class="text-xs text-zinc-400">({{ $check->required }})</span></span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $check->passed ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                            {{ $check->current }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('system.install.complete') }}" class="rounded-2xl border border-zinc-200 bg-white p-6 space-y-4">
            @csrf
            @if ($installToken !== '')
                <input type="hidden" name="install_token" value="{{ $installToken }}" />
            @endif
            <h2 class="text-base font-semibold">2. Application &amp; Super Admin Account</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-medium text-zinc-600 mb-1">Site Name</label>
                    <input type="text" name="app_name" value="{{ old('app_name', $appName) }}" required class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-600 mb-1">Application URL</label>
                    <input type="url" name="app_url" value="{{ old('app_url', $appUrl) }}" required class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-600 mb-1">Super Admin Name</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" required class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-600 mb-1">Super Admin Email</label>
                    <input type="email" name="admin_email" value="{{ old('admin_email') }}" required class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-600 mb-1">Super Admin Password (min 12 chars)</label>
                    <input type="password" name="admin_password" required minlength="12" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-600 mb-1">Confirm Password</label>
                    <input type="password" name="admin_password_confirmation" required minlength="12" class="w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm" />
                </div>
            </div>

            @if ($envWritable)
                <label class="flex items-center gap-2 text-xs text-zinc-600 pt-1">
                    <input type="checkbox" name="write_env" value="1" checked class="rounded border-zinc-300" />
                    <span>Persist Site Name and Application URL to <code>.env</code> (whitelisted keys only; preserves <code>APP_KEY</code>)</span>
                </label>
            @endif

            <div class="flex justify-end pt-2">
                <button
                    type="submit"
                    @disabled(! $allPassed)
                    class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50"
                >
                    Complete Installation &amp; Lock Installer
                </button>
            </div>
        </form>
    </div>
</body>
</html>
