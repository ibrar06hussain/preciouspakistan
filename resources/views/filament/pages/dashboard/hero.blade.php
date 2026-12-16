<div class="pp-dash-hero rounded-2xl p-6 text-white shadow-md">
    <div class="relative z-10 flex flex-col gap-5">
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider text-amber-300 ring-1 ring-white/15">
                        {{ implode(', ', $roles) ?: 'Staff Operations' }}
                    </span>
                    <span class="text-xs text-emerald-100/80">
                        {{ $displayNow }} ({{ $displayTimezone }})
                    </span>
                    @if (! empty($analytics['includes_sample_data']))
                        <span class="inline-flex items-center rounded-full bg-amber-500/20 px-2.5 py-0.5 text-[11px] font-semibold text-amber-200 ring-1 ring-amber-400/40">
                            Includes Sample Demo Data
                        </span>
                    @endif
                </div>

                <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                    {{ $greeting }}, {{ $staffUser?->name ?? 'Team' }}
                </h2>

                <p class="text-sm text-emerald-50/90 max-w-2xl">
                    {{ $analytics['today_summary'] ?? 'All operational queues are clear right now.' }}
                </p>
            </div>

            {{-- Period Switcher & Manual Refresh --}}
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div class="inline-flex items-center rounded-xl bg-black/25 p-1 ring-1 ring-white/15 backdrop-blur-xs" role="group" aria-label="Analytics period">
                    @foreach ($periods as $key => $label)
                        <button
                            type="button"
                            wire:click="setPeriod('{{ $key }}')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $analytics['period'] === $key ? 'bg-amber-600 text-white shadow-xs' : 'text-emerald-100/80 hover:text-white hover:bg-white/10' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <button
                    type="button"
                    wire:click="refreshDashboard"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-white/12 hover:bg-white/20 px-3.5 py-2 text-xs font-semibold text-white ring-1 ring-white/20 transition cursor-pointer"
                >
                    <x-filament::icon icon="heroicon-o-arrow-path" class="h-4 w-4" wire:loading.class="animate-spin" wire:target="refreshDashboard,setPeriod" />
                    <span>Refresh</span>
                    <span class="text-[11px] font-normal text-emerald-100/75 hidden sm:inline">&middot; {{ $refreshedAt }}</span>
                </button>
            </div>
        </div>

        {{-- Quick Actions Bar --}}
        @if (! empty($quickActions))
            <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-white/15">
                @foreach ($quickActions as $action)
                    @php
                        $btnClasses = match ($action['tone'] ?? 'neutral') {
                            'primary' => 'bg-amber-600 text-white hover:bg-amber-500 border-amber-500 shadow-xs',
                            'warning' => 'bg-emerald-700 text-white hover:bg-emerald-600 border-emerald-500/60 shadow-xs',
                            'outline' => 'bg-transparent text-white border-white/30 hover:border-amber-400 hover:text-amber-300',
                            default => 'bg-white/10 text-white border-white/15 hover:bg-white/20',
                        };
                    @endphp
                    <a
                        href="{{ $action['url'] }}"
                        @if (! empty($action['external'])) target="_blank" rel="noopener noreferrer" @endif
                        class="inline-flex items-center gap-1.5 rounded-lg border px-3.5 py-2 text-xs font-semibold transition {{ $btnClasses }}"
                    >
                        <span>{{ $action['label'] }}</span>
                        @if (! empty($action['external']))
                            <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="h-3.5 w-3.5" />
                        @endif
                    </a>
                @endforeach
                <span class="ml-auto hidden xl:inline-flex items-center gap-1.5 text-xs text-emerald-100/75">
                    Press <kbd class="rounded bg-white/15 px-1.5 py-0.5 text-[11px] font-semibold text-white ring-1 ring-white/20">Ctrl+K</kbd> to jump anywhere
                </span>
            </div>
        @endif
    </div>
</div>
