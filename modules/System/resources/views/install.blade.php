<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Install — {{ $appName }}</title>
    @if ($hasViteManifest)
        @vite(['resources/css/app.css'])
    @else
        <style>
            *{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;background:#f4f4f5;color:#18181b;padding:40px 16px;line-height:1.5}
            .wrap{max-width:680px;margin:0 auto;display:grid;gap:20px}.card{background:#fff;border:1px solid #e4e4e7;border-radius:16px;padding:24px}
            .pill{display:inline-block;padding:4px 12px;border-radius:999px;font-size:12px;font-weight:600}
            .pill-brand{background:#e0e7ff;color:#3730a3}.pill-ok{background:#d1fae5;color:#065f46}.pill-bad{background:#ffe4e6;color:#9f1239}
            .grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px}
            input[type=text],input[type=url],input[type=email],input[type=password]{width:100%;padding:9px 12px;border:1px solid #d4d4d8;border-radius:8px;font-size:14px}
            label{display:block;font-size:12px;font-weight:600;color:#52525b;margin-bottom:4px}
            .btn{background:#4f46e5;color:#fff;border:0;border-radius:12px;padding:11px 22px;font-size:14px;font-weight:600;cursor:pointer}
            .btn:disabled{opacity:.5;cursor:not-allowed}
        </style>
    @endif
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900 antialiased py-12 px-4">
    <div class="mx-auto max-w-2xl space-y-6 wrap">
        <div class="text-center space-y-2" style="text-align:center">
            <span class="inline-flex rounded-full bg-indigo-100 px-3 py-1 text-xs font-semibold text-indigo-700 pill pill-brand">Stage 2 of 2 · Web Installer</span>
            <h1 class="text-3xl font-bold tracking-tight">Install {{ $appName }}</h1>
            <p class="text-sm text-zinc-600">Run database migrations, publish admin assets, create your Super Admin account, and permanently lock the installer.</p>
        </div>

        <div class="rounded-2xl border border-zinc-200 bg-white p-6 space-y-3 card">
            <h2 class="text-base font-semibold">1. Server &amp; Database Readiness</h2>
            <ul class="divide-y divide-zinc-100 text-sm" style="list-style:none;padding:0;margin:0">
                @foreach ($checks as $check)
                    <li class="py-2 flex items-center justify-between gap-3" style="display:flex;justify-content:space-between;align-items:center;padding:8px 0">
                        <span>{{ $check->name }} <span class="text-xs text-zinc-400">({{ $check->required }})</span></span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold pill {{ $check->passed ? 'bg-emerald-100 text-emerald-800 pill-ok' : 'bg-rose-100 text-rose-800 pill-bad' }}">
                            {{ $check->current }}
                        </span>
                    </li>
                @endforeach
                <li class="py-2 flex items-center justify-between gap-3" style="display:flex;justify-content:space-between;align-items:center;padding:8px 0">
                    <span>Database Connectivity</span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold pill {{ $dbConnected ? 'bg-emerald-100 text-emerald-800 pill-ok' : 'bg-rose-100 text-rose-800 pill-bad' }}">
                        {{ $dbConnected ? $dbDetail : 'Connection Error' }}
                    </span>
                </li>
            </ul>
            @if (! $dbConnected)
                <p class="text-xs text-rose-700">{{ $dbDetail }}</p>
            @endif
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 space-y-1">
                @foreach ($errors->all() as $err)
                    <p>{{ $err }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('system.install.complete') }}" class="rounded-2xl border border-zinc-200 bg-white p-6 space-y-4 card" onsubmit="this.querySelector('button[type=submit]').disabled=true;this.querySelector('button[type=submit]').textContent='Running migrations & seeding...';">
            @csrf
            @if ($installToken !== '')
                <input type="hidden" name="install_token" value="{{ $installToken }}" />
            @endif
            <h2 class="text-base font-semibold">2. Application &amp; Super Admin Account</h2>

            <div class="grid gap-4 sm:grid-cols-2 grid2">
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

            <div class="flex justify-end pt-2" style="display:flex;justify-content:flex-end;margin-top:12px">
                <button
                    type="submit"
                    @disabled(! $allPassed || ! $dbConnected)
                    class="rounded-xl bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50 btn"
                >
                    Complete Installation &amp; Lock Installer
                </button>
            </div>
        </form>
    </div>
</body>
</html>
