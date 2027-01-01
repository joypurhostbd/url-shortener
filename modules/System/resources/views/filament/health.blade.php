<x-filament-panels::page>
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($this->checks as $check)
            <div class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-5 flex items-start justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $check->name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $check->detail }}</p>
                </div>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase {{ $check->status === 'ok' ? 'bg-emerald-100 text-emerald-800' : ($check->status === 'error' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                    {{ $check->status }}
                </span>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
