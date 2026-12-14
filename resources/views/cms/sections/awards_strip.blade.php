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

        <div class="mt-9 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($awards as $award)
                <div class="flex flex-col items-center justify-center rounded-2xl border border-emerald-900/10 bg-white p-5 text-center shadow-xs hover:border-amber-600/50 hover:shadow-md transition">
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
        </div>
    </div>
</section>
