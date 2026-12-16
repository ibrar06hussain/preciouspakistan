@if (! empty($analytics['kpis']))
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach ($analytics['kpis'] as $key => $kpi)
            @php
                $delta = $kpi['delta_percent'];
                $isPositive = $delta !== null && $delta > 0;
                $isNegative = $delta !== null && $delta < 0;
                $hasActivity = ($kpi['value'] ?? 0) > 0;
            @endphp
            <a
                href="{{ $kpi['url'] }}"
                class="pp-dash-card group block p-5 hover:border-amber-500/70 dark:hover:border-amber-500/70 transition"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            {{ $kpi['label'] }}
                        </p>
                        <p class="text-2xl font-extrabold tracking-tight text-gray-950 dark:text-white">
                            {{ $kpi['display_value'] }}
                        </p>
                        @if (! empty($kpi['usd_display']))
                            <p class="text-xs font-semibold text-amber-600 dark:text-amber-400">
                                + {{ $kpi['usd_display'] }} secondary
                            </p>
                        @endif
                    </div>

                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 group-hover:bg-amber-50 group-hover:text-amber-600 dark:group-hover:bg-amber-950/60 dark:group-hover:text-amber-400 transition">
                        <x-filament::icon :icon="$kpi['icon']" class="h-5 w-5" />
                    </span>
                </div>

                <div class="mt-4 flex items-center justify-between gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <span class="text-xs font-medium text-gray-500 dark:text-gray-400 truncate">
                        {{ $kpi['sub_label'] }}
                    </span>

                    @if ($delta === null)
                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $hasActivity ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                            {{ $hasActivity ? 'New' : '0%' }}
                        </span>
                    @elseif ($isPositive)
                        <span class="inline-flex items-center gap-0.5 rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 px-2 py-0.5 text-[11px] font-semibold">
                            &#9650; {{ $delta }}%
                        </span>
                    @elseif ($isNegative)
                        <span class="inline-flex items-center gap-0.5 rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 px-2 py-0.5 text-[11px] font-semibold">
                            &#9660; {{ abs($delta) }}%
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 px-2 py-0.5 text-[11px] font-semibold">
                            0%
                        </span>
                    @endif
                </div>
            </a>
        @endforeach
    </div>
@endif
