@php
    // Pull live published tours from the catalog for interactive homepage filtering, with safe CMS fallback.
    $liveTours = collect();
    if (\Illuminate\Support\Facades\Schema::hasTable('tours')) {
        $liveTours = \App\Modules\Tours\Models\Tour::query()
            ->where('status', \App\Modules\Tours\Models\Tour::STATUS_PUBLISHED)
            ->with(['destinations.region'])
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->limit(18)
            ->get();
    }

    $tourCards = $liveTours->isNotEmpty()
        ? $liveTours->map(function (\App\Modules\Tours\Models\Tour $t): array {
            $regionNames = $t->destinations->map(fn ($d) => $d->region?->name)->filter()->unique()->values()->all();
            $regionSlugs = $t->destinations->map(fn ($d) => $d->region?->slug)->filter()->unique()->values()->all();
            $destNames = $t->destinations->pluck('name')->unique()->values()->all();

            return [
                'id' => $t->id,
                'title' => $t->title,
                'slug' => $t->slug,
                'category' => $t->category,
                'category_label' => \App\Modules\Tours\Models\Tour::CATEGORIES[$t->category] ?? ucfirst($t->category),
                'difficulty' => $t->difficulty,
                'difficulty_label' => \App\Modules\Tours\Models\Tour::DIFFICULTIES[$t->difficulty] ?? ucfirst($t->difficulty),
                'duration_days' => (int) $t->duration_days,
                'duration_label' => "{$t->duration_days} Days / {$t->duration_nights} Nights",
                'region_label' => $regionNames !== [] ? implode(' · ', $regionNames) : 'Pakistan',
                'region_slugs' => $regionSlugs,
                'destinations' => $destNames,
                'price_pkr' => $t->base_price_pkr !== null ? (float) $t->base_price_pkr : null,
                'price_usd' => $t->base_price_usd !== null ? (float) $t->base_price_usd : null,
                'display_pkr' => $t->displayPrice('PKR'),
                'display_usd' => $t->displayPrice('USD'),
                'is_custom_quote' => $t->pricing_model === \App\Modules\Tours\Models\Tour::PRICING_CUSTOM_QUOTE,
                'supports_nomad' => (bool) $t->supports_nomad_addon,
                'summary' => $t->summary ?? '',
                'detail_href' => route('tours.show', ['slug' => $t->slug]),
                'book_href' => route('bookings.create', ['slug' => $t->slug]),
                'image_desktop' => \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($t->hero_image_url, '/images/samples/desktop/tour-hunza.svg'),
                'image_mobile' => \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($t->hero_image_mobile_url, \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($t->hero_image_url, '/images/samples/mobile/tour-hunza.svg')),
                'is_sample' => (bool) $t->is_sample_content,
            ];
        })->values()->all()
        : array_map(fn (array $item, int $idx): array => [
            'id' => $idx + 1,
            'title' => $item['title'] ?? '',
            'slug' => '',
            'category' => 'sightseeing',
            'category_label' => 'Sightseeing',
            'difficulty' => 'easy',
            'difficulty_label' => 'Easy',
            'duration_days' => 5,
            'duration_label' => $item['duration'] ?? '',
            'region_label' => $item['region'] ?? 'Pakistan',
            'region_slugs' => [],
            'destinations' => [],
            'price_pkr' => null,
            'price_usd' => null,
            'display_pkr' => $item['price_display'] ?? 'Request Quote',
            'display_usd' => $item['price_display'] ?? 'Request Quote',
            'is_custom_quote' => true,
            'supports_nomad' => false,
            'summary' => $item['summary'] ?? '',
            'detail_href' => $item['cta_href'] ?? '/tours',
            'book_href' => $item['cta_href'] ?? '/contact',
            'image_desktop' => '/images/samples/desktop/tour-hunza.svg',
            'image_mobile' => '/images/samples/mobile/tour-hunza.svg',
            'is_sample' => (bool) ($item['is_sample'] ?? true),
        ], $config['items'] ?? [], array_keys($config['items'] ?? []));

    $filterRegions = \Illuminate\Support\Facades\Schema::hasTable('geo_regions')
        ? \App\Modules\Destinations\Models\Region::query()->where('is_active', true)->orderBy('sort_order')->get(['slug', 'name'])->toArray()
        : [];
    $filterCategories = \App\Modules\Tours\Models\Tour::CATEGORIES;
    $filterDifficulties = \App\Modules\Tours\Models\Tour::DIFFICULTIES;
@endphp

<section
    id="tours-showcase"
    class="{{ $styleClass }}"
    x-data="{
        tours: @js($tourCards),
        search: '',
        region: '',
        category: '',
        difficulty: '',
        currency: 'PKR',
        maxBudgetUsd: 2500,
        nomadOnly: false,
        sort: 'featured',
        get filteredTours() {
            const q = this.search.trim().toLowerCase();
            let list = this.tours.filter(t => {
                if (q && !(t.title.toLowerCase().includes(q) || t.region_label.toLowerCase().includes(q) || t.summary.toLowerCase().includes(q) || t.destinations.join(' ').toLowerCase().includes(q))) {
                    return false;
                }
                if (this.region && !t.region_slugs.includes(this.region)) {
                    return false;
                }
                if (this.category && t.category !== this.category) {
                    return false;
                }
                if (this.difficulty && t.difficulty !== this.difficulty) {
                    return false;
                }
                if (this.nomadOnly && !t.supports_nomad) {
                    return false;
                }
                if (!t.is_custom_quote && t.price_usd !== null && t.price_usd > Number(this.maxBudgetUsd)) {
                    return false;
                }
                return true;
            });

            if (this.sort === 'price_asc') {
                list = [...list].sort((a, b) => (a.price_pkr ?? 999999999) - (b.price_pkr ?? 999999999));
            } else if (this.sort === 'duration_asc') {
                list = [...list].sort((a, b) => a.duration_days - b.duration_days);
            } else if (this.sort === 'duration_desc') {
                list = [...list].sort((a, b) => b.duration_days - a.duration_days);
            }
            return list;
        },
        resetFilters() {
            this.search = '';
            this.region = '';
            this.category = '';
            this.difficulty = '';
            this.maxBudgetUsd = 2500;
            this.nomadOnly = false;
            this.sort = 'featured';
        }
    }"
>
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.section-heading
                :eyebrow="$config['eyebrow'] ?? 'Featured Tour Packages'"
                :title="$config['heading'] ?? 'Explore & Filter Pakistan Tours'"
                :subtitle="$config['subtitle'] ?? 'Filter curated company-operated tours by region, travel style, trekking difficulty, and budget.'"
            />
            <a href="{{ route('tours.index') }}" class="text-sm font-bold text-emerald-800 hover:text-emerald-950 whitespace-nowrap">
                Open Full Tour Catalog &rarr;
            </a>
        </div>

        {{-- Interactive Homepage Filter Panel --}}
        <div class="mt-8 rounded-2xl bg-white border border-slate-200 shadow-sm p-4 sm:p-5 space-y-4">
            {{-- Travel Style Category Pills --}}
            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter by travel style">
                <button
                    type="button"
                    @click="category = ''"
                    :class="category === '' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    class="rounded-full px-3.5 py-1.5 text-xs font-bold transition cursor-pointer"
                >
                    All Styles
                </button>
                @foreach ($filterCategories as $catKey => $catLabel)
                    <button
                        type="button"
                        @click="category = category === '{{ $catKey }}' ? '' : '{{ $catKey }}'"
                        :class="category === '{{ $catKey }}' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="rounded-full px-3.5 py-1.5 text-xs font-bold transition cursor-pointer"
                    >
                        {{ $catLabel }}
                    </button>
                @endforeach
            </div>

            {{-- Filter Controls Row --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 pt-2 border-t border-slate-100 items-end">
                <div class="lg:col-span-3">
                    <label for="home-filter-q" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Keyword / Destination</label>
                    <input
                        id="home-filter-q"
                        type="text"
                        x-model="search"
                        placeholder="Hunza, Skardu, Trek, Honeymoon..."
                        class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-600 focus:ring-emerald-600"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="home-filter-region" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Region</label>
                    <select id="home-filter-region" x-model="region" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">All 7 Regions</option>
                        @foreach ($filterRegions as $r)
                            <option value="{{ $r['slug'] }}">{{ $r['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="home-filter-difficulty" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Difficulty</label>
                    <select id="home-filter-difficulty" x-model="difficulty" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="">Any Difficulty</option>
                        @foreach ($filterDifficulties as $dKey => $dLabel)
                            <option value="{{ $dKey }}">{{ $dLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <div class="flex items-center justify-between">
                        <label for="home-filter-budget" class="text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            Max Price: <span class="text-emerald-800" x-text="'USD ' + Number(maxBudgetUsd).toLocaleString()"></span>
                        </label>
                        <div class="inline-flex rounded-md border border-slate-200 overflow-hidden text-[11px] font-bold">
                            <button type="button" @click="currency = 'PKR'" :class="currency === 'PKR' ? 'bg-emerald-700 text-white' : 'bg-white text-slate-600'" class="px-2 py-0.5 cursor-pointer">PKR</button>
                            <button type="button" @click="currency = 'USD'" :class="currency === 'USD' ? 'bg-emerald-700 text-white' : 'bg-white text-slate-600'" class="px-2 py-0.5 cursor-pointer">USD</button>
                        </div>
                    </div>
                    <input
                        id="home-filter-budget"
                        type="range"
                        min="200"
                        max="2500"
                        step="50"
                        x-model="maxBudgetUsd"
                        class="mt-2 w-full accent-amber-600 cursor-pointer"
                    >
                </div>

                <div class="lg:col-span-2">
                    <label for="home-filter-sort" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Sort By</label>
                    <select id="home-filter-sort" x-model="sort" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <option value="featured">Featured First</option>
                        <option value="price_asc">Price: Low to High</option>
                        <option value="duration_asc">Duration: Shortest</option>
                        <option value="duration_desc">Duration: Longest</option>
                    </select>
                </div>
            </div>

            {{-- Filter Footer Status & Digital Nomad Toggle --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-100 text-xs">
                <div class="flex items-center gap-4">
                    <span class="font-semibold text-slate-700">
                        Showing <span class="text-emerald-800 font-bold" x-text="filteredTours.length"></span> of <span x-text="tours.length"></span> tours
                    </span>
                    <label class="inline-flex items-center gap-1.5 font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" x-model="nomadOnly" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                        <span>Digital Nomad Ready</span>
                    </label>
                </div>
                <button type="button" @click="resetFilters()" class="font-semibold text-amber-600 hover:text-amber-700 hover:underline cursor-pointer">
                    Reset All Filters
                </button>
            </div>
        </div>

        {{-- Filtered Tour Cards Grid --}}
        <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
            <template x-for="tour in filteredTours" :key="tour.id">
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/40 hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <a :href="tour.detail_href" class="block aspect-[4/3] sm:aspect-[16/10] w-full overflow-hidden bg-emerald-950 relative">
                            <picture class="block w-full h-full">
                                <source media="(max-width: 767px)" :srcset="tour.image_mobile">
                                <source media="(min-width: 768px)" :srcset="tour.image_desktop">
                                <img :src="tour.image_desktop" :alt="tour.title" loading="lazy" class="w-full h-full object-cover hover:scale-105 transition duration-500">
                            </picture>
                            <span class="absolute top-3 right-3 rounded-full bg-emerald-950/80 border border-amber-400/30 backdrop-blur-xs px-2.5 py-1 text-[11px] font-bold text-amber-200" x-text="tour.duration_label"></span>
                        </a>
                        <div class="p-5 space-y-3">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                    :class="tour.is_sample ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900'"
                                    x-text="tour.category_label"
                                ></span>
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700" x-text="tour.difficulty_label"></span>
                            </div>

                            <h3 class="text-lg font-bold text-slate-900 leading-snug">
                                <a :href="tour.detail_href" class="hover:text-emerald-800 transition" x-text="tour.title"></a>
                            </h3>

                            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800" x-text="tour.region_label"></p>
                            <p class="text-sm leading-relaxed text-slate-600 line-clamp-3" x-text="tour.summary"></p>

                            <template x-if="tour.supports_nomad">
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-900 bg-amber-50 border border-amber-600/30 rounded-full px-2.5 py-0.5">
                                    Digital Nomad Add-On Available
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="px-5 pb-5 pt-4 flex items-center justify-between gap-3 border-t border-slate-100">
                        <div>
                            <span class="block text-[11px] font-medium uppercase tracking-wider text-slate-500">Starting From</span>
                            <span class="text-sm font-extrabold text-slate-900" x-text="currency === 'USD' ? tour.display_usd : tour.display_pkr"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <a :href="tour.detail_href" class="rounded-lg border border-emerald-800/25 px-3 py-2 text-xs font-bold text-emerald-900 hover:bg-emerald-50 transition">Details</a>
                            <a :href="tour.book_href" class="rounded-lg bg-amber-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-amber-700 transition">Book / Quote</a>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Empty Filter State --}}
        <div x-show="filteredTours.length === 0" style="display: none;" class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center space-y-3">
            <p class="text-base font-bold text-slate-800">No tours match your current filters.</p>
            <p class="text-sm text-slate-600">Try clearing a filter or requesting a custom private itinerary tailored to your dates.</p>
            <div class="flex justify-center gap-3 pt-2">
                <button type="button" @click="resetFilters()" class="rounded-lg border border-emerald-700 px-4 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-50 cursor-pointer">Reset Filters</button>
                <a href="/contact" class="rounded-lg bg-emerald-700 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-800">Request Custom Tour</a>
            </div>
        </div>
    </div>
</section>
