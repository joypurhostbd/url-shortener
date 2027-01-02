<x-layouts.public max-width="max-w-3xl" main-class="py-12 sm:py-16 space-y-8" :livewire="true">
    @includeIf('appearance::partials.ad-slot', ['placement' => 'home_top'])

    <div class="text-center space-y-3">
        <span class="inline-flex items-center rounded-full border border-indigo-200 dark:border-indigo-900 bg-indigo-50 dark:bg-indigo-950/60 px-3 py-1 text-xs font-medium text-indigo-700 dark:text-indigo-300">
            {{ t_ui('hero_badge', 'JoypurHost Infrastructure · Fast & Secure Short Links') }}
        </span>
        <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-zinc-900 dark:text-white">
            {{ t_ui('hero_title', 'Shorten, protect, and manage every link') }}
        </h1>
        <p class="text-sm sm:text-base text-zinc-600 dark:text-zinc-400 max-w-xl mx-auto">
            {{ t_ui('hero_subtitle', 'Create clean short links with custom aliases, password protection, expiration rules, and enterprise-grade moderation.') }}
        </p>
    </div>

    <livewire:link::guest-shortener />

    @includeIf('appearance::partials.ad-slot', ['placement' => 'home_bottom'])
</x-layouts.public>
