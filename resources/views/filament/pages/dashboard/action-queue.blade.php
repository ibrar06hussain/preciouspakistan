@php
    $actionQueue = $analytics['action_queue'] ?? [];
@endphp

@if (! empty($actionQueue))
    <div class="pp-dash-card p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-gray-950 dark:text-white">Action Queue</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Items requiring staff review</p>
            </div>
            <x-filament::icon icon="heroicon-o-bell-alert" class="h-5 w-5 text-amber-600 dark:text-amber-400" />
        </div>

        <div class="space-y-2">
            @foreach ($actionQueue as $item)
                @php
                    $isActive = $item['count'] > 0;
                    $badgeClasses = match (true) {
                        ! $isActive => 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400',
                        $item['tone'] === 'danger' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200',
                        $item['tone'] === 'info' => 'bg-sky-100 text-sky-800 dark:bg-sky-900/50 dark:text-sky-200',
                        default => 'bg-amber-100 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200',
                    };
                @endphp
                <a
                    href="{{ $item['url'] }}"
                    class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 transition {{ $isActive ? 'border-gray-200 dark:border-gray-700/80 bg-gray-50/70 dark:bg-gray-800/50 hover:border-amber-500 dark:hover:border-amber-500' : 'border-gray-100 dark:border-gray-800/60 bg-transparent opacity-65 hover:opacity-100' }}"
                >
                    <span class="text-sm font-medium {{ $isActive ? 'text-gray-900 dark:text-white' : 'text-gray-500 dark:text-gray-400' }}">
                        {{ $item['label'] }}
                    </span>
                    <span class="inline-flex min-w-7 items-center justify-center rounded-full px-2 py-0.5 text-xs font-bold {{ $badgeClasses }}">
                        {{ $item['count'] }}
                    </span>
                </a>
            @endforeach
        </div>
    </div>
@endif
