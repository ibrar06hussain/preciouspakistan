@php
    $charts = $analytics['charts'] ?? [];
    $bookingsChart = $charts['bookings'] ?? null;
    $revenueChart = $charts['revenue'] ?? null;
@endphp

@if ($bookingsChart || $revenueChart)
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        @if ($bookingsChart)
            <div class="pp-dash-card p-5 {{ $revenueChart ? 'xl:col-span-2' : 'xl:col-span-3' }} space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-gray-950 dark:text-white">Bookings Trend</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Tour/Trek &amp; Car Rental volume over {{ strtolower($analytics['period_label']) }}
                        </p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-medium text-gray-600 dark:text-gray-300">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-emerald-700 inline-block"></span>
                            Tour &amp; Trek
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-xs bg-amber-500 inline-block"></span>
                            Car Rentals
                        </span>
                    </div>
                </div>

                @if (($bookingsChart['total_sum'] ?? 0) === 0)
                    <div class="flex h-44 items-center justify-center rounded-xl border border-dashed border-gray-200 dark:border-gray-800 text-sm text-gray-500 dark:text-gray-400">
                        No bookings recorded in the last {{ strtolower($analytics['period_label']) }}.
                    </div>
                @else
                    <div class="w-full overflow-hidden">
                        <svg viewBox="0 0 {{ $bookingsChart['width'] }} {{ $bookingsChart['height'] }}" class="w-full h-52 select-none" role="img" aria-label="Bookings stacked bar chart">
                            @foreach ($bookingsChart['ticks'] as $tick)
                                <line
                                    x1="{{ $bookingsChart['plot_left'] }}"
                                    y1="{{ $tick['y'] }}"
                                    x2="{{ $bookingsChart['plot_right'] }}"
                                    y2="{{ $tick['y'] }}"
                                    class="stroke-gray-200 dark:stroke-gray-800"
                                    stroke-width="1"
                                    stroke-dasharray="{{ $loop->first ? '0' : '3 3' }}"
                                />
                                <text
                                    x="{{ $bookingsChart['plot_left'] - 6 }}"
                                    y="{{ $tick['y'] + 3 }}"
                                    text-anchor="end"
                                    class="fill-gray-400 dark:fill-gray-500 text-[10px]"
                                >{{ $tick['label'] }}</text>
                            @endforeach

                            @foreach ($bookingsChart['bars'] as $bar)
                                <g>
                                    <title>{{ $bar['tooltip'] }}</title>
                                    @if ($bar['primary_h'] > 0)
                                        <rect
                                            x="{{ $bar['x'] }}"
                                            y="{{ $bar['primary_y'] }}"
                                            width="{{ $bar['bar_width'] }}"
                                            height="{{ $bar['primary_h'] }}"
                                            rx="2"
                                            class="fill-emerald-700 dark:fill-emerald-500"
                                        />
                                    @endif
                                    @if ($bar['secondary_h'] > 0)
                                        <rect
                                            x="{{ $bar['x'] }}"
                                            y="{{ $bar['secondary_y'] }}"
                                            width="{{ $bar['bar_width'] }}"
                                            height="{{ $bar['secondary_h'] }}"
                                            rx="2"
                                            class="fill-amber-500 dark:fill-amber-400"
                                        />
                                    @endif
                                    @if ($bar['show_label'])
                                        <text
                                            x="{{ $bar['center_x'] }}"
                                            y="{{ $bookingsChart['height'] - 6 }}"
                                            text-anchor="middle"
                                            class="fill-gray-500 dark:fill-gray-400 text-[10px]"
                                        >{{ $bar['label'] }}</text>
                                    @endif
                                </g>
                            @endforeach
                        </svg>
                    </div>
                @endif
            </div>
        @endif

        @if ($revenueChart)
            <div class="pp-dash-card p-5 {{ $bookingsChart ? 'xl:col-span-1' : 'xl:col-span-3' }} space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-gray-950 dark:text-white">Revenue Trend</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            PKR primary &middot; USD thin dashed
                        </p>
                    </div>
                    <div class="flex items-center gap-3 text-xs font-medium text-gray-600 dark:text-gray-300">
                        <span class="inline-flex items-center gap-1">
                            <span class="h-0.5 w-3.5 bg-emerald-700 inline-block"></span>
                            PKR
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <span class="h-0.5 w-3.5 border-t-2 border-dashed border-amber-500 inline-block"></span>
                            USD
                        </span>
                    </div>
                </div>

                @if (($revenueChart['primary_sum'] ?? 0) <= 0 && ($revenueChart['secondary_sum'] ?? 0) <= 0)
                    <div class="flex h-44 items-center justify-center rounded-xl border border-dashed border-gray-200 dark:border-gray-800 text-sm text-gray-500 dark:text-gray-400">
                        No payments collected in the last {{ strtolower($analytics['period_label']) }}.
                    </div>
                @else
                    <div class="w-full overflow-hidden">
                        <svg viewBox="0 0 {{ $revenueChart['width'] }} {{ $revenueChart['height'] }}" class="w-full h-52 select-none" role="img" aria-label="Revenue trend chart">
                            <defs>
                                <linearGradient id="pp-rev-fill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#10b981" stop-opacity="0.22" />
                                    <stop offset="100%" stop-color="#10b981" stop-opacity="0.01" />
                                </linearGradient>
                            </defs>

                            @foreach ($revenueChart['ticks'] as $tick)
                                <line
                                    x1="{{ $revenueChart['plot_left'] }}"
                                    y1="{{ $tick['y'] }}"
                                    x2="{{ $revenueChart['plot_right'] }}"
                                    y2="{{ $tick['y'] }}"
                                    class="stroke-gray-200 dark:stroke-gray-800"
                                    stroke-width="1"
                                    stroke-dasharray="{{ $loop->first ? '0' : '3 3' }}"
                                />
                                <text
                                    x="{{ $revenueChart['plot_left'] - 6 }}"
                                    y="{{ $tick['y'] + 3 }}"
                                    text-anchor="end"
                                    class="fill-gray-400 dark:fill-gray-500 text-[10px]"
                                >{{ $tick['label'] }}</text>
                            @endforeach

                            @if (filled($revenueChart['primary_area_path']))
                                <path d="{{ $revenueChart['primary_area_path'] }}" fill="url(#pp-rev-fill)" />
                            @endif

                            @if (filled($revenueChart['primary_line_path']))
                                <path
                                    d="{{ $revenueChart['primary_line_path'] }}"
                                    fill="none"
                                    class="stroke-emerald-700 dark:stroke-emerald-400"
                                    stroke-width="2.25"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            @endif

                            @if (filled($revenueChart['secondary_line_path']) && ($revenueChart['secondary_sum'] ?? 0) > 0)
                                <path
                                    d="{{ $revenueChart['secondary_line_path'] }}"
                                    fill="none"
                                    class="stroke-amber-500 dark:stroke-amber-400"
                                    stroke-width="1.5"
                                    stroke-dasharray="4 3"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                />
                            @endif

                            @foreach ($revenueChart['points'] as $pt)
                                <g>
                                    <title>{{ $pt['tooltip'] }}</title>
                                    @if ($pt['primary_value'] > 0)
                                        <circle cx="{{ $pt['x'] }}" cy="{{ $pt['primary_y'] }}" r="3" class="fill-emerald-700 dark:fill-emerald-400" />
                                    @endif
                                    @if ($pt['show_label'])
                                        <text
                                            x="{{ $pt['x'] }}"
                                            y="{{ $revenueChart['height'] - 6 }}"
                                            text-anchor="middle"
                                            class="fill-gray-500 dark:fill-gray-400 text-[10px]"
                                        >{{ $pt['label'] }}</text>
                                    @endif
                                </g>
                            @endforeach
                        </svg>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endif
