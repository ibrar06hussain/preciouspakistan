@php
    $liveRegions = \Illuminate\Support\Facades\Schema::hasTable('geo_regions')
        ? \App\Modules\Destinations\Models\Region::query()->where('is_active', true)->withCount('destinations')->orderBy('sort_order')->limit(10)->get()
        : collect();
    $eyebrow = filled($config['eyebrow'] ?? null) ? $config['eyebrow'] : 'Explore Pakistan';
    $heading = filled($config['heading'] ?? null) ? $config['heading'] : 'Destinations';
    $subtitle = filled($config['subtitle'] ?? null) ? $config['subtitle'] : null;
@endphp

<section id="regions" class="{{ $styleClass }}">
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
                <x-ui.badge tone="amber">All 7 Regions</x-ui.badge>
                <a href="{{ route('destinations.index') }}" class="text-sm font-bold text-amber-600 hover:text-amber-700 whitespace-nowrap">View All Destinations &rarr;</a>
            </div>
        </div>

        @if ($liveRegions->isNotEmpty())
            <x-ui.horizontal-slider label="Destinations" :interval="4400">
                @foreach ($liveRegions->take(10) as $region)
                    <a href="{{ $region->publicUrl() }}" class="w-[80%] sm:w-[46%] lg:w-[23.5%] shrink-0 snap-start group relative overflow-hidden rounded-2xl bg-emerald-950 shadow-sm hover:shadow-xl transition aspect-[4/5] sm:aspect-[3/4] flex flex-col justify-end">
                        <div class="absolute inset-0">
                            <x-ui.responsive-picture
                                :desktop="$region->hero_image_url"
                                :mobile="$region->hero_image_mobile_url"
                                :alt="$region->name"
                                fallback-desktop="/images/samples/desktop/dest-hunza.svg"
                                fallback-mobile="/images/samples/mobile/dest-hunza.svg"
                                img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/90 via-emerald-950/35 to-transparent"></div>
                        </div>
                        <div class="relative z-10 p-5 text-center space-y-1.5">
                            <h3 class="text-xl font-extrabold text-white tracking-tight group-hover:text-amber-300 transition">{{ $region->name }}</h3>
                            <span class="inline-flex items-center rounded-full bg-amber-600/90 px-3 py-0.5 text-[11px] font-bold text-white">
                                {{ $region->destinations_count }} {{ \Illuminate\Support\Str::plural('Destination', $region->destinations_count) }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </x-ui.horizontal-slider>
        @else
            <x-ui.horizontal-slider label="Destinations" :interval="4400">
                @foreach (array_slice($config['regions'] ?? [], 0, 10) as $region)
                    <x-ui.card class="w-[80%] sm:w-[46%] lg:w-[23.5%] shrink-0 snap-start flex flex-col justify-between hover:border-emerald-300 hover:shadow-md transition">
                        <div class="space-y-2.5">
                            <x-ui.badge tone="emerald">{{ $region['tag'] ?? 'Pakistan' }}</x-ui.badge>
                            <h3 class="text-lg font-bold text-slate-900">{{ $region['name'] ?? '' }}</h3>
                            <p class="text-sm leading-relaxed text-slate-600">{{ $region['highlights'] ?? '' }}</p>
                        </div>
                    </x-ui.card>
                @endforeach
            </x-ui.horizontal-slider>
        @endif
    </div>
</section>
