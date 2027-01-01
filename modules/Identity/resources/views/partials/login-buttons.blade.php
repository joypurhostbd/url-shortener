@php
    $socialProviders = app(\Modules\Identity\Services\SocialAuthManager::class)->enabledProviders();
@endphp

@if (count($socialProviders) > 0)
    <div class="space-y-3">
        <div class="relative flex items-center justify-center">
            <div class="w-full border-t border-zinc-200 dark:border-zinc-700"></div>
            <span class="bg-white dark:bg-zinc-900 px-3 text-xs uppercase text-zinc-400">Or continue with</span>
            <div class="w-full border-t border-zinc-200 dark:border-zinc-700"></div>
        </div>

        <div class="grid gap-2 {{ count($socialProviders) > 1 ? 'sm:grid-cols-'.min(3, count($socialProviders)) : '' }}">
            @foreach ($socialProviders as $oauth)
                <a
                    href="{{ route('identity.social.redirect', ['provider' => $oauth->provider()->value]) }}"
                    class="inline-flex items-center justify-center rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 py-2 text-sm font-medium text-zinc-700 dark:text-zinc-200 hover:bg-zinc-50 dark:hover:bg-zinc-700"
                >
                    {{ $oauth->provider()->label() }}
                </a>
            @endforeach
        </div>
    </div>
@endif
