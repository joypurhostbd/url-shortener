<div class="w-full space-y-6">
    @if ($canShorten)
        <form wire:submit="shorten" class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 shadow-sm space-y-4">
            <div class="space-y-1.5">
                <label for="guest-original-url" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                    {{ __('Paste a long URL') }}
                </label>
                <div class="flex flex-col sm:flex-row gap-3">
                    <input
                        id="guest-original-url"
                        type="url"
                        wire:model="original_url"
                        placeholder="https://example.com/very/long/url"
                        required
                        class="flex-1 rounded-xl border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-4 py-3 text-sm text-zinc-900 dark:text-zinc-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white hover:bg-indigo-500 disabled:opacity-60 transition cursor-pointer"
                    >
                        <span wire:loading.remove wire:target="shorten">{{ __('Shorten URL') }}</span>
                        <span wire:loading wire:target="shorten">{{ __('Shortening...') }}</span>
                    </button>
                </div>
                @error('original_url')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @if (count($systemDomains) > 1)
                    <div>
                        <label for="guest-domain-id" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">
                            {{ __('Domain') }}
                        </label>
                        <select
                            id="guest-domain-id"
                            wire:model="domain_id"
                            class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 py-2 text-sm text-zinc-900 dark:text-zinc-100"
                        >
                            @foreach ($systemDomains as $domain)
                                <option value="{{ $domain->id }}">{{ $domain->host }}</option>
                            @endforeach
                        </select>
                        @error('domain_id')
                            <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div class="{{ count($systemDomains) > 1 ? '' : 'sm:col-span-2' }}">
                    <label for="guest-custom-slug" class="block text-xs font-medium text-zinc-500 dark:text-zinc-400 mb-1">
                        {{ __('Custom Alias (optional)') }}
                    </label>
                    <input
                        id="guest-custom-slug"
                        type="text"
                        wire:model="custom_slug"
                        placeholder="my-custom-link"
                        class="w-full rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-800 px-3 py-2 text-sm text-zinc-900 dark:text-zinc-100"
                    />
                    @error('custom_slug')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($captchaDriver->value !== 'none' && $captchaSiteKey)
                <div class="pt-1">
                    @if ($captchaDriver->value === 'turnstile')
                        <div class="cf-turnstile" data-sitekey="{{ $captchaSiteKey }}" data-callback="onTurnstileToken"></div>
                        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
                        <script>
                            window.onTurnstileToken = function (token) {
                                @this.set('captcha_token', token);
                            };
                        </script>
                    @elseif ($captchaDriver->value === 'recaptcha_v3')
                        <script src="https://www.google.com/recaptcha/api.js?render={{ urlencode($captchaSiteKey) }}" async defer></script>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Protected by Google reCAPTCHA v3.') }}</p>
                    @endif
                    @error('captcha_token')
                        <p class="text-xs text-red-600 dark:text-red-400 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </form>

        @if ($createdShortUrl)
            <div
                x-data="{ copied: false }"
                class="rounded-2xl border border-emerald-200 dark:border-emerald-900 bg-emerald-50/70 dark:bg-emerald-950/40 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wider text-emerald-700 dark:text-emerald-400">{{ __('Your Short Link is Ready') }}</p>
                    <a href="{{ $createdShortUrl }}" target="_blank" rel="noopener noreferrer" class="block text-lg font-semibold text-zinc-900 dark:text-white truncate hover:underline">
                        {{ $createdShortUrl }}
                    </a>
                    <p class="text-xs text-zinc-600 dark:text-zinc-400 truncate">{{ $createdOriginalUrl }}</p>
                </div>
                <button
                    type="button"
                    x-on:click="navigator.clipboard.writeText(@js($createdShortUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                    class="shrink-0 inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500 transition cursor-pointer"
                >
                    <span x-show="!copied">{{ __('Copy Link') }}</span>
                    <span x-show="copied" x-cloak>{{ __('Copied!') }}</span>
                </button>
            </div>
        @endif
    @else
        <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-8 text-center space-y-4">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">
                {{ $isPrivate ? __('Private Service Mode') : __('Sign In to Shorten Links') }}
            </h2>
            <p class="text-sm text-zinc-600 dark:text-zinc-400 max-w-md mx-auto">
                {{ $isPrivate ? __('This URL shortener instance is restricted to authorized accounts.') : __('Anonymous URL shortening is disabled by the administrator.') }}
            </p>
            <div class="pt-1">
                <a href="{{ route('login') }}" class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500 transition">
                    {{ __('Sign In') }}
                </a>
            </div>
        </div>
    @endif

    @if ($showHistory && count($recentLinks) > 0)
        <div class="rounded-2xl border border-zinc-200 dark:border-zinc-800 bg-white dark:bg-zinc-900 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ __('Your Recent Links (Last 10)') }}</h2>
                <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Stored for this browser session') }}</span>
            </div>
            <div class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ($recentLinks as $item)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2" x-data="{ copied: false }">
                        <div class="min-w-0">
                            <a href="{{ $item['short_url'] }}" target="_blank" rel="noopener noreferrer" class="text-sm font-medium text-indigo-600 dark:text-indigo-400 hover:underline block truncate">
                                {{ $item['short_url'] }}
                            </a>
                            <p class="text-xs text-zinc-500 dark:text-zinc-400 truncate">{{ $item['original_url'] }}</p>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <span class="text-xs text-zinc-500 dark:text-zinc-400">{{ $item['clicks_count'] }} {{ \Illuminate\Support\Str::plural('click', $item['clicks_count']) }}</span>
                            <button
                                type="button"
                                x-on:click="navigator.clipboard.writeText(@js($item['short_url'])); copied = true; setTimeout(() => copied = false, 1500)"
                                class="rounded-md border border-zinc-300 dark:border-zinc-700 px-2.5 py-1 text-xs font-medium text-zinc-700 dark:text-zinc-300 hover:bg-zinc-100 dark:hover:bg-zinc-800 cursor-pointer"
                            >
                                <span x-show="!copied">{{ __('Copy') }}</span>
                                <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
