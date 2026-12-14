@php
    $stories = is_array($config['stories'] ?? null) && $config['stories'] !== []
        ? $config['stories']
        : [
            [
                'category' => 'Travel Guide',
                'title' => 'Top 10 Best Places to Visit in Pakistan',
                'excerpt' => 'From Hunza’s apricot-blossom terraces and Attabad Lake to Skardu’s granite peaks and Lahore’s heritage walled city.',
                'image' => '/images/samples/desktop/dest-hunza.svg',
                'href' => '/destinations',
            ],
            [
                'category' => 'Seasonal Guide',
                'title' => 'Blossom & Autumn Seasons in Hunza and Skardu',
                'excerpt' => 'Exact month-by-month timing for spring cherry blossoms, summer high passes, and golden October foliage.',
                'image' => '/images/samples/desktop/tour-hunza.svg',
                'href' => '/tours',
            ],
            [
                'category' => 'Trekking Prep',
                'title' => 'Northern Pakistan Trekking Permits & Packing Checklist',
                'excerpt' => 'Everything you need to know about altitude acclimatization, local porters, camp gear, and trail safety.',
                'image' => '/images/samples/desktop/dest-hunza.svg',
                'href' => '/easy-to-moderate',
            ],
            [
                'category' => 'Overland',
                'title' => 'Karakoram Highway Road Trip: Islamabad to Khunjerab Pass',
                'excerpt' => 'Route stops, 4x4 vehicle recommendations, and scenic overlooks along one of the world’s highest paved highways.',
                'image' => '/images/samples/desktop/car-prado.svg',
                'href' => '/fleet',
            ],
        ];
@endphp

<section id="stories-guides" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.section-heading
                :eyebrow="$config['eyebrow'] ?? 'Journal & Field Notes'"
                :title="$config['heading'] ?? 'Stories and Guides'"
                :subtitle="$config['subtitle'] ?? 'Local insights, seasonal itineraries, and practical travel tips from our expedition leaders.'"
                :icon="$config['icon'] ?? null"
                :icon-url="$config['icon_image_url'] ?? null"
                :dark="$isDarkStyle"
            />
        </div>

        <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($stories as $story)
                <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <a href="{{ $story['href'] ?? '/tours' }}" class="block aspect-[16/10] w-full overflow-hidden bg-emerald-950 relative">
                            <img
                                src="{{ \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($story['image'] ?? null, '/images/samples/desktop/dest-hunza.svg') }}"
                                alt="{{ $story['title'] ?? 'Pakistan Travel Story' }}"
                                loading="lazy"
                                decoding="async"
                                fetchpriority="low"
                                class="h-full w-full object-cover group-hover:scale-105 transition duration-500"
                            >
                            @if (filled($story['category'] ?? null))
                                <span class="absolute top-3 left-3 rounded-full bg-amber-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                    {{ $story['category'] }}
                                </span>
                            @endif
                        </a>
                        <div class="p-5 space-y-2">
                            <div class="flex items-start gap-2.5">
                                @if (filled($story['icon'] ?? null))
                                    <x-ui.section-icon :name="$story['icon']" size="sm" tone="emerald" />
                                @endif
                                <h3 class="text-base font-bold text-emerald-950 leading-snug group-hover:text-amber-600 transition">
                                    <a href="{{ $story['href'] ?? '/tours' }}">{{ $story['title'] ?? '' }}</a>
                                </h3>
                            </div>
                            <p class="text-xs leading-relaxed text-slate-600 line-clamp-3">
                                {{ $story['excerpt'] ?? '' }}
                            </p>
                        </div>
                    </div>
                    <div class="px-5 pb-4 pt-2">
                        <a href="{{ $story['href'] ?? '/tours' }}" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-800 group-hover:text-amber-600 transition">
                            Read Guide &rarr;
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
