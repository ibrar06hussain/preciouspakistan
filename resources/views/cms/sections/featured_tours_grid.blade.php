@php
    $limit = max(10, min(12, (int) ($config['limit'] ?? 10)));
    $featuredTours = \Illuminate\Support\Facades\Schema::hasTable('tours')
        ? \App\Modules\Tours\Models\Tour::query()
            ->where('status', \App\Modules\Tours\Models\Tour::STATUS_PUBLISHED)
            ->where('category', '!=', 'trekking')
            ->with(['destinations.region'])
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->limit($limit)
            ->get()
        : collect();

    if ($featuredTours->isEmpty() && \Illuminate\Support\Facades\Schema::hasTable('tours')) {
        $featuredTours = \App\Modules\Tours\Models\Tour::query()
            ->where('status', \App\Modules\Tours\Models\Tour::STATUS_PUBLISHED)
            ->with(['destinations.region'])
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    $eyebrow = filled($config['eyebrow'] ?? null) ? $config['eyebrow'] : 'Curated Pakistan Journeys';
    $heading = filled($config['heading'] ?? null) ? $config['heading'] : 'Featured Tour Packages';
    $subtitle = filled($config['subtitle'] ?? null) ? $config['subtitle'] : null;
    $ctaLabel = filled($config['cta_label'] ?? null) ? $config['cta_label'] : 'View All Tours';
    $ctaHref = filled($config['cta_href'] ?? null) ? $config['cta_href'] : route('tours.index');
@endphp

<section id="featured-tours" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.section-heading
                :eyebrow="$eyebrow"
                :title="$heading"
                :subtitle="$subtitle"
                :icon="$config['icon'] ?? null"
                :icon-url="$config['icon_image_url'] ?? null"
                :dark="$isDarkStyle"
            />
            <div class="flex items-center gap-3">
                <x-ui.badge tone="amber">Deluxe &bull; Luxury &bull; Premium</x-ui.badge>
                <a href="{{ $ctaHref }}" class="text-sm font-bold text-amber-600 hover:text-amber-700 whitespace-nowrap">{{ $ctaLabel }} &rarr;</a>
            </div>
        </div>

        <x-ui.horizontal-slider label="Featured Tour Packages" :interval="4000">
            @foreach ($featuredTours as $tour)
                <article class="w-[84%] sm:w-[46%] lg:w-[23.5%] shrink-0 snap-start group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <a href="{{ $tour->publicUrl() }}" class="block aspect-[4/3] w-full overflow-hidden bg-emerald-950 relative">
                            <x-ui.responsive-picture
                                :desktop="$tour->hero_image_url"
                                :mobile="$tour->hero_image_mobile_url"
                                :alt="$tour->title"
                                fallback-desktop="/images/samples/desktop/tour-hunza.svg"
                                fallback-mobile="/images/samples/mobile/tour-hunza.svg"
                                img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                            />
                            <span class="absolute top-3 left-3 rounded-full bg-emerald-950/80 border border-amber-400/30 backdrop-blur-xs px-2.5 py-0.5 text-[11px] font-bold text-amber-200">
                                {{ $tour->duration_days }}D / {{ $tour->duration_nights }}N
                            </span>
                            @if ($tour->is_featured)
                                <span class="absolute top-3 right-3 rounded-full bg-amber-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white shadow-xs">
                                    Featured
                                </span>
                            @endif
                        </a>

                        <div class="p-4 space-y-2">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-600">
                                {{ $tour->destinations->first()?->name ?: ($tour->destinations->first()?->region?->name ?: 'Northern Pakistan') }}
                            </p>
                            <h3 class="text-base font-bold text-emerald-950 leading-snug line-clamp-2 group-hover:text-emerald-800 transition">
                                <a href="{{ $tour->publicUrl() }}">{{ $tour->title }}</a>
                            </h3>
                            <p class="text-xs leading-relaxed text-slate-600 line-clamp-2">
                                {{ $tour->summary }}
                            </p>
                        </div>
                    </div>

                    <div class="px-4 pb-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <div>
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">From</span>
                            <span class="text-sm font-extrabold text-emerald-950">
                                @if ($tour->base_price_usd > 0)
                                    ${{ number_format((float) $tour->base_price_usd, 0) }}
                                @elseif ($tour->base_price_pkr > 0)
                                    PKR {{ number_format((float) $tour->base_price_pkr, 0) }}
                                @else
                                    Request Quote
                                @endif
                            </span>
                        </div>
                        <a href="{{ $tour->publicUrl() }}" class="rounded-lg bg-emerald-800 hover:bg-amber-600 px-3 py-1.5 text-xs font-bold text-white transition">
                            Explore
                        </a>
                    </div>
                </article>
            @endforeach
        </x-ui.horizontal-slider>
    </div>
</section>
