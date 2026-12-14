@php
    $awards = is_array($config['items'] ?? null) && $config['items'] !== []
        ? $config['items']
        : [
            ['title' => 'DTS Licensed Operator', 'subtitle' => 'Department of Tourist Services Pakistan', 'icon' => 'badge-check'],
            ['title' => 'Alpine Expedition Safety', 'subtitle' => 'Certified Local Mountain Guides', 'icon' => 'shield-check'],
            ['title' => 'Company-Owned Fleet', 'subtitle' => 'Vetted Mountain Drivers Included', 'icon' => 'car'],
            ['title' => 'Sustainable Tourism', 'subtitle' => 'Community-First Mountain Operations', 'icon' => 'leaf'],
            ['title' => 'Transparent Quotations', 'subtitle' => 'Clear PKR & USD Invoicing', 'icon' => 'wallet'],
            ['title' => '24/7 Ground Support', 'subtitle' => 'Islamabad, Hunza & Skardu Desks', 'icon' => 'headset'],
        ];
@endphp

<section id="awards" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <x-ui.section-heading
            :eyebrow="$config['eyebrow'] ?? 'Trusted Across Pakistan'"
            :title="$config['heading'] ?? 'Awards and Recognitions'"
            :subtitle="$config['subtitle'] ?? null"
            :icon="$config['icon'] ?? null"
            :icon-url="$config['icon_image_url'] ?? null"
            :dark="$isDarkStyle"
            align="center"
        />

        <x-ui.horizontal-slider label="Awards and Recognitions" :interval="3400" gap-class="gap-4">
            @foreach (array_slice($awards, 0, 10) as $award)
                <div class="w-[47%] sm:w-[31%] md:w-[23.5%] lg:w-[15.5%] shrink-0 snap-start flex flex-col items-center justify-center rounded-2xl border border-emerald-900/10 bg-white p-5 text-center shadow-xs hover:border-amber-600/50 hover:shadow-md transition">
                    <x-ui.section-icon
                        :name="$award['icon'] ?? 'badge-check'"
                        :custom-url="$award['icon_image_url'] ?? null"
                        size="md"
                        tone="amber"
                        class="mb-3 rounded-full"
                    />
                    <h3 class="text-xs font-bold text-emerald-950 leading-snug">{{ $award['title'] ?? '' }}</h3>
                    @if (filled($award['subtitle'] ?? null))
                        <p class="mt-1 text-[11px] leading-snug text-slate-500">{{ $award['subtitle'] }}</p>
                    @endif
                </div>
            @endforeach
        </x-ui.horizontal-slider>
    </div>
</section>
