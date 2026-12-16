@php
    $upcoming = $analytics['upcoming'] ?? [];
    $canSeeUpcoming = auth()->user()?->can('bookings.view') || auth()->user()?->can('vehicles.view');
@endphp

@if ($canSeeUpcoming)
    <div class="pp-dash-card p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-gray-950 dark:text-white">Upcoming Departures</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Next 14 days across tours &amp; fleet</p>
            </div>
            <x-filament::icon icon="heroicon-o-clock" class="h-5 w-5 text-emerald-700 dark:text-emerald-400" />
        </div>

        @if (empty($upcoming))
            <div class="rounded-xl border border-dashed border-gray-200 dark:border-gray-800 p-6 text-center text-sm text-gray-500 dark:text-gray-400">
                No departures scheduled in the next 14 days.
            </div>
        @else
            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach ($upcoming as $dep)
                    <a
                        href="{{ $dep['url'] }}"
                        class="flex items-center gap-3 py-2.5 -mx-2 px-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800/50 transition"
                    >
                        <div class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl bg-emerald-50 text-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-200 border border-emerald-200/70 dark:border-emerald-800/60">
                            <span class="text-sm font-extrabold leading-none">{{ $dep['day_label'] }}</span>
                            <span class="text-[10px] font-bold tracking-wider uppercase opacity-75">{{ $dep['month_label'] }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                                {{ $dep['customer_name'] }}
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                {{ $dep['title'] }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $dep['type'] === 'Car Rental' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200' }}">
                            {{ $dep['type'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
@endif
