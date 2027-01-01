<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-semibold text-zinc-900 dark:text-white">{{ $title }}</h1>
            @if ($subtitle)
                <p class="text-sm text-zinc-500 dark:text-zinc-400 break-all">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            @foreach ([7, 30, 90] as $range)
                <flux:button
                    type="button"
                    size="sm"
                    :variant="$days === $range ? 'primary' : 'ghost'"
                    wire:click="setDays({{ $range }})"
                >
                    {{ $range }}d
                </flux:button>
            @endforeach

            @if ($exportUrl)
                <a
                    href="{{ $exportUrl }}?days={{ $days }}"
                    class="inline-flex items-center rounded-lg border border-zinc-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 px-3 py-1.5 text-xs font-medium text-zinc-700 dark:text-zinc-200 hover:bg-zinc-100 dark:hover:bg-zinc-800 transition"
                >
                    Export CSV
                </a>
            @endif
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Human Hits ({{ $days }}d)</p>
            <p class="mt-1 text-2xl font-semibold text-zinc-900 dark:text-white">{{ number_format($summary->totalHits) }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Unique Visitors ({{ $days }}d)</p>
            <p class="mt-1 text-2xl font-semibold text-indigo-600 dark:text-indigo-400">{{ number_format($summary->uniqueHits) }}</p>
        </div>
        <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5">
            <p class="text-xs font-medium text-zinc-500 dark:text-zinc-400">Filtered Bot Hits</p>
            <p class="mt-1 text-2xl font-semibold text-zinc-600 dark:text-zinc-300">{{ number_format($summary->botHits) }}</p>
        </div>
    </div>

    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-6 space-y-4">
        <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Daily Traffic Trend</h2>
        <div class="flex items-end gap-1 h-40 w-full pt-2">
            @foreach ($summary->dailySeries as $point)
                @php
                    $pct = $maxDaily > 0 ? (int) round(($point->totalHits / $maxDaily) * 100) : 0;
                    $height = max(2, $pct);
                @endphp
                <div class="flex-1 flex flex-col items-center justify-end h-full group relative">
                    <div
                        class="w-full rounded-t bg-indigo-500/80 group-hover:bg-indigo-600 transition-all"
                        style="height: {{ $height }}%"
                        title="{{ $point->date }}: {{ $point->totalHits }} hits ({{ $point->uniqueHits }} unique)"
                    ></div>
                </div>
            @endforeach
        </div>
        <div class="flex justify-between text-xs text-zinc-400">
            <span>{{ $summary->dailySeries[0]->date ?? '' }}</span>
            <span>{{ $summary->dailySeries[count($summary->dailySeries) - 1]->date ?? '' }}</span>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ([
            'Top Countries' => $summary->topCountries,
            'Top Referrers' => $summary->topReferrers,
            'Devices' => $summary->topDevices,
            'Browsers' => $summary->topBrowsers,
            'Operating Systems' => $summary->topOs,
        ] as $cardTitle => $items)
            <div class="rounded-xl border border-zinc-200 dark:border-zinc-700 bg-white dark:bg-zinc-900 p-5 space-y-3">
                <h3 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ $cardTitle }}</h3>
                @if (count($items) === 0)
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">No data recorded yet.</p>
                @else
                    <ul class="space-y-2 text-sm">
                        @foreach ($items as $item)
                            <li class="flex items-center justify-between gap-2">
                                <span class="truncate text-zinc-700 dark:text-zinc-300">{{ $item->label }}</span>
                                <span class="font-medium text-zinc-900 dark:text-white">{{ number_format($item->count) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
</div>
