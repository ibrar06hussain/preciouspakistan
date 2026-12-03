@php
    $awards = is_array($config['items'] ?? null) && $config['items'] !== []
        ? $config['items']
        : [
            ['title' => 'DTS Licensed Operator', 'subtitle' => 'Department of Tourist Services Pakistan'],
            ['title' => 'Alpine Expedition Safety', 'subtitle' => 'Certified Local Mountain Guides'],
            ['title' => 'Company-Owned Fleet', 'subtitle' => 'Vetted Mountain Drivers Included'],
            ['title' => 'Sustainable Tourism', 'subtitle' => 'Community-First Mountain Operations'],
            ['title' => 'Transparent Quotations', 'subtitle' => 'Clear PKR & USD Invoicing'],
            ['title' => '24/7 Ground Support', 'subtitle' => 'Islamabad, Hunza & Skardu Desks'],
        ];
@endphp

<section id="awards" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <x-ui.section-heading
            :eyebrow="$config['eyebrow'] ?? 'Trusted Across Pakistan'"
            :title="$config['heading'] ?? 'Awards and Recognitions'"
            :subtitle="$config['subtitle'] ?? null"
            align="center"
        />

        <div class="mt-9 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($awards as $award)
                <div class="flex flex-col items-center justify-center rounded-2xl border border-emerald-900/10 bg-white p-5 text-center shadow-xs hover:border-amber-600/50 hover:shadow-md transition">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 border border-amber-600/30 text-amber-600 mb-3" aria-hidden="true">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" />
                        </svg>
                    </span>
                    <h3 class="text-xs font-bold text-emerald-950 leading-snug">{{ $award['title'] ?? '' }}</h3>
                    @if (filled($award['subtitle'] ?? null))
                        <p class="mt-1 text-[11px] leading-snug text-slate-500">{{ $award['subtitle'] }}</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
