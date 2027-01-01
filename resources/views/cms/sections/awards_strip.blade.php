@php
    $hasAwardsTable = \Illuminate\Support\Facades\Schema::hasTable('award_recognitions');
    $useDbAwards = $hasAwardsTable && \App\Modules\Cms\Models\AwardRecognition::query()->exists();

    if ($useDbAwards) {
        $awards = \App\Modules\Cms\Models\AwardRecognition::query()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->map(fn (\App\Modules\Cms\Models\AwardRecognition $row): array => [
                'title' => $row->title,
                'subtitle' => $row->subtitle,
                'icon' => $row->icon ?: 'badge-check',
                'icon_image_url' => $row->logo_image_url,
                'link_url' => $row->link_url,
            ])
            ->all();
    } else {
        $awards = is_array($config['items'] ?? null) && $config['items'] !== []
            ? array_slice($config['items'], 0, 10)
            : [
                ['title' => 'DTS Licensed Operator', 'subtitle' => 'Department of Tourist Services Pakistan', 'icon' => 'badge-check'],
                ['title' => 'Alpine Expedition Safety', 'subtitle' => 'Certified Local Mountain Guides', 'icon' => 'shield-check'],
                ['title' => 'Company-Owned Fleet', 'subtitle' => 'Vetted Mountain Drivers Included', 'icon' => 'car'],
                ['title' => 'Sustainable Tourism', 'subtitle' => 'Community-First Mountain Operations', 'icon' => 'leaf'],
                ['title' => 'Transparent Quotations', 'subtitle' => 'Clear PKR & USD Invoicing', 'icon' => 'wallet'],
                ['title' => '24/7 Ground Support', 'subtitle' => 'Islamabad, Hunza & Skardu Desks', 'icon' => 'headset'],
            ];
    }

    $sectionTitle = filled($config['heading'] ?? null) ? $config['heading'] : 'Registrations & Recognitions';
@endphp

<section id="awards" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <x-ui.section-heading
            :eyebrow="$config['eyebrow'] ?? 'Trusted Across Pakistan'"
            :title="$sectionTitle"
            :subtitle="$config['subtitle'] ?? null"
            :icon="$config['icon'] ?? null"
            :icon-url="$config['icon_image_url'] ?? null"
            :dark="$isDarkStyle"
            align="center"
        />

        @if ($awards !== [])
            <x-ui.horizontal-slider label="Registrations & Recognitions" :interval="3400" gap-class="gap-4">
                @foreach ($awards as $award)
                    @php
                        $linkUrl = trim((string) ($award['link_url'] ?? ''));
                        $hasSafeLink = $linkUrl !== '' && (str_starts_with($linkUrl, '/') || str_starts_with($linkUrl, 'http://') || str_starts_with($linkUrl, 'https://'));
                    @endphp
                    @if ($hasSafeLink)
                        <a
                            href="{{ $linkUrl }}"
                            @if (! str_starts_with($linkUrl, '/')) target="_blank" rel="noopener noreferrer" @endif
                            class="w-[47%] sm:w-[31%] md:w-[23.5%] lg:w-[15.5%] shrink-0 snap-start flex flex-col items-center justify-center rounded-2xl border border-emerald-900/10 bg-white p-5 text-center shadow-xs hover:border-amber-600/50 hover:shadow-md transition"
                        >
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
                        </a>
                    @else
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
                    @endif
                @endforeach
            </x-ui.horizontal-slider>
        @endif
    </div>
</section>
