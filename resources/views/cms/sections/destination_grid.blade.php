@php
    $liveRegions = \Illuminate\Support\Facades\Schema::hasTable('geo_regions')
        ? \App\Modules\Destinations\Models\Region::query()->where('is_active', true)->withCount('destinations')->orderBy('sort_order')->get()
        : collect();
@endphp

<section id="regions" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.section-heading
                :eyebrow="$config['eyebrow'] ?? 'All-Pakistan Destinations'"
                :title="$config['heading'] ?? 'Explore Every Region of Pakistan'"
                :subtitle="$config['subtitle'] ?? null"
            />
            <a href="{{ route('destinations.index') }}" class="text-sm font-bold text-amber-600 hover:text-amber-700 whitespace-nowrap">
                Interactive Destinations Map &rarr;
            </a>
        </div>

        @if ($liveRegions->isNotEmpty())
            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($liveRegions as $region)
                    <a href="{{ $region->publicUrl() }}" class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col">
                        <div class="aspect-[4/3] sm:aspect-[16/10] w-full overflow-hidden bg-emerald-950 relative">
                            <x-ui.responsive-picture
                                :desktop="$region->hero_image_url"
                                :mobile="$region->hero_image_mobile_url"
                                :alt="$region->name"
                                fallback-desktop="/images/samples/desktop/dest-hunza.svg"
                                fallback-mobile="/images/samples/mobile/dest-hunza.svg"
                                img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                            />
                            <span class="absolute bottom-2.5 left-2.5 rounded-full bg-emerald-950/80 border border-amber-400/30 backdrop-blur-xs px-2.5 py-0.5 text-[11px] font-bold text-amber-200">
                                {{ $region->destinations_count }} {{ \Illuminate\Support\Str::plural('Destination', $region->destinations_count) }}
                            </span>
                        </div>
                        <div class="p-4 space-y-1.5 flex-1">
                            <h3 class="text-base font-bold text-slate-900 group-hover:text-emerald-800 transition">{{ $region->name }}</h3>
                            <p class="text-xs leading-relaxed text-slate-600 line-clamp-2">{{ $region->tagline ?: $region->summary }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($config['regions'] ?? [] as $region)
                    <x-ui.card class="flex flex-col justify-between hover:border-emerald-300 hover:shadow-md transition">
                        <div class="space-y-2.5">
                            <x-ui.badge tone="emerald">{{ $region['tag'] ?? 'Pakistan' }}</x-ui.badge>
                            <h3 class="text-lg font-bold text-slate-900">{{ $region['name'] ?? '' }}</h3>
                            <p class="text-sm leading-relaxed text-slate-600">{{ $region['highlights'] ?? '' }}</p>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>
        @endif
    </div>
</section>
