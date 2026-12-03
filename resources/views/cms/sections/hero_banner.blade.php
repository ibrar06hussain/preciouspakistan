@php
    $heroClass = ($themeColorPreset['hero_class'] ?? null) ?: 'pp-hero-pattern';
    $slides = is_array($config['slides'] ?? null) ? array_values($config['slides']) : [];
    $showSearchBar = (bool) ($config['show_search_bar'] ?? false);

    // Load live Pakistan regions & destinations for the hierarchical Location search dropdown when search bar is shown.
    $searchRegions = collect();
    if ($showSearchBar && \Illuminate\Support\Facades\Schema::hasTable('geo_regions')) {
        $searchRegions = \App\Modules\Destinations\Models\Region::query()
            ->where('is_active', true)
            ->with(['destinations' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('sort_order')
            ->get();
    }

    $tourCategories = \App\Modules\Tours\Models\Tour::CATEGORIES;
@endphp

<section
    class="relative overflow-hidden {{ $slides === [] ? $heroClass : 'bg-emerald-950' }} text-white"
    x-data="{
        slides: @js($slides),
        activeSlide: 0,
        paused: false,
        timer: null,
        searchTab: 'tours',
        locationOpen: false,
        locationQuery: '',
        selectedRegion: '',
        selectedDestination: '',
        selectedLabel: '',
        fleetLocationOpen: false,
        fleetLocationLabel: '',
        fleetDestination: '',
        init() {
            if (this.slides.length > 1) {
                this.timer = setInterval(() => {
                    if (!this.paused) {
                        this.activeSlide = (this.activeSlide + 1) % this.slides.length;
                    }
                }, 5000);
            }
        },
        nextSlide() {
            if (this.slides.length > 1) {
                this.activeSlide = (this.activeSlide + 1) % this.slides.length;
            }
        },
        prevSlide() {
            if (this.slides.length > 1) {
                this.activeSlide = (this.activeSlide - 1 + this.slides.length) % this.slides.length;
            }
        },
        selectRegion(slug, name) {
            this.selectedRegion = slug;
            this.selectedDestination = '';
            this.selectedLabel = name;
            this.locationQuery = name;
            this.locationOpen = false;
        },
        selectDestination(slug, name) {
            this.selectedDestination = slug;
            this.selectedRegion = '';
            this.selectedLabel = name;
            this.locationQuery = name;
            this.locationOpen = false;
        },
        clearLocation() {
            this.selectedRegion = '';
            this.selectedDestination = '';
            this.selectedLabel = '';
            this.locationQuery = '';
        }
    }"
    @mouseenter="paused = true"
    @mouseleave="paused = false"
>
    {{-- Background Crossfade Slideshow (Device-Aware Desktop 16:9 vs Mobile 4:5) --}}
    @if ($slides !== [])
        <div class="absolute inset-0 z-0" aria-hidden="true">
            @foreach ($slides as $idx => $slide)
                @php
                    $mediaType = ($slide['media_type'] ?? 'image') === 'video' && filled($slide['video_url'] ?? null) ? 'video' : 'image';
                    $slideDesktop = \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($slide['image_url'] ?? null, '/images/hero/hunza-karakoram.svg');
                    $slideMobile = \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($slide['mobile_image_url'] ?? null, $slideDesktop);
                    $slideVideo = $mediaType === 'video' ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($slide['video_url'] ?? null) : null;
                    $trimStart = max(0.0, (float) ($slide['trim_start'] ?? 0));
                    $trimEnd = isset($slide['trim_end']) && (float) $slide['trim_end'] > $trimStart ? (float) $slide['trim_end'] : null;
                    $muteAudio = array_key_exists('mute_audio', $slide) ? (bool) $slide['mute_audio'] : true;
                    $volumePct = $muteAudio ? 0 : max(0, min(100, (int) ($slide['volume'] ?? 70)));
                    $videoFrag = ($trimStart > 0 || $trimEnd !== null)
                        ? '#t=' . $trimStart . ($trimEnd !== null ? ',' . $trimEnd : '')
                        : '';
                @endphp
                <div
                    x-show="activeSlide === {{ $idx }}"
                    x-transition:enter="transition-opacity ease-out duration-700"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition-opacity ease-in duration-700"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute inset-0"
                >
                    @if ($mediaType === 'video' && $slideVideo)
                        <video
                            src="{{ $slideVideo }}{{ $videoFrag }}"
                            poster="{{ $slideDesktop }}"
                            autoplay
                            playsinline
                            preload="{{ $idx === 0 ? 'metadata' : 'none' }}"
                            @if ($muteAudio) muted @endif
                            @if ($trimEnd === null && $trimStart <= 0) loop @endif
                            x-init="
                                const vid = $el;
                                const tStart = {{ $trimStart }};
                                const tEnd = {{ $trimEnd !== null ? $trimEnd : 'null' }};
                                const isMuted = {{ $muteAudio ? 'true' : 'false' }};
                                const vol = {{ number_format($volumePct / 100, 2, '.', '') }};
                                vid.muted = isMuted;
                                vid.volume = isMuted ? 0 : vol;
                                vid.addEventListener('loadedmetadata', () => {
                                    if (tStart > 0 && vid.currentTime < tStart) vid.currentTime = tStart;
                                });
                                vid.addEventListener('timeupdate', () => {
                                    if (tEnd !== null && vid.currentTime >= tEnd) {
                                        vid.currentTime = tStart;
                                        vid.play().catch(() => {});
                                    }
                                });
                                vid.addEventListener('ended', () => {
                                    vid.currentTime = tStart;
                                    vid.play().catch(() => {});
                                });
                                $watch('activeSlide', (val) => {
                                    if (val === {{ $idx }}) {
                                        vid.play().catch(() => {});
                                    } else {
                                        vid.pause();
                                    }
                                });
                            "
                            class="w-full h-full object-cover"
                        ></video>
                    @else
                        <picture class="block w-full h-full">
                            <source media="(max-width: 767px)" srcset="{{ $slideMobile }}">
                            <source media="(min-width: 768px)" srcset="{{ $slideDesktop }}">
                            <img src="{{ $slideDesktop }}" alt="{{ $slide['location_badge'] ?? 'Precious Pakistan' }}" class="w-full h-full object-cover" loading="{{ $idx === 0 ? 'eager' : 'lazy' }}">
                        </picture>
                    @endif
                </div>
            @endforeach
            <div class="absolute inset-0 bg-gradient-to-b from-emerald-950/75 via-emerald-950/55 to-emerald-950/85"></div>
        </div>
    @endif

    <div class="relative z-10 mx-auto max-w-7xl px-4 {{ $showSearchBar ? 'pt-14 pb-20 sm:pt-20 sm:pb-24' : 'py-16 sm:py-24' }} sm:px-6 lg:px-8">
        <div class="{{ $showSearchBar ? 'mx-auto max-w-4xl text-center' : 'max-w-3xl' }} space-y-5">
            @if (filled($config['badge'] ?? null))
                <div class="{{ $showSearchBar ? 'flex justify-center' : '' }}">
                    <x-ui.badge tone="dark">{{ $config['badge'] }}</x-ui.badge>
                </div>
            @endif

            <h1 class="text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl lg:leading-[1.08] drop-shadow-sm">
                {{ $config['heading'] ?? 'Precious Pakistan' }}
            </h1>

            @if (filled($config['subheading'] ?? null))
                <p class="text-base leading-relaxed text-emerald-50/95 sm:text-xl {{ $showSearchBar ? 'mx-auto max-w-2xl' : '' }}">
                    {{ $config['subheading'] }}
                </p>
            @endif

            {{-- Active Slide Location Caption Pill --}}
            @if ($slides !== [])
                <div class="{{ $showSearchBar ? 'flex justify-center' : '' }} pt-1">
                    <template x-if="slides[activeSlide] && slides[activeSlide].location_badge">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/15 backdrop-blur-sm border border-white/20 px-3.5 py-1 text-xs font-medium text-emerald-100">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                            <span x-text="slides[activeSlide].location_badge"></span>
                            <span x-show="slides[activeSlide].caption" class="hidden sm:inline text-white/75" x-text="'— ' + slides[activeSlide].caption"></span>
                        </span>
                    </template>
                </div>
            @endif

            {{-- Floating Multi-Service Search Bar (Tours + Company Fleet Cars Rental) --}}
            @if ($showSearchBar)
                <div class="pt-4 text-left">
                    {{-- Service Tabs (Tours | Cars Rental — NO standalone hotels per business rules) --}}
                    <div class="flex items-center justify-center gap-2 mb-3" role="tablist" aria-label="Search service type">
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="searchTab === 'tours'"
                            @click="searchTab = 'tours'"
                            :class="searchTab === 'tours' ? 'bg-white text-emerald-900 shadow-md' : 'bg-white/15 text-white hover:bg-white/25 backdrop-blur-sm'"
                            class="inline-flex items-center gap-2 rounded-full px-5 py-2 text-sm font-bold transition cursor-pointer"
                        >
                            <span>Tours &amp; Treks</span>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="searchTab === 'fleet'"
                            @click="searchTab = 'fleet'"
                            :class="searchTab === 'fleet' ? 'bg-white text-emerald-900 shadow-md' : 'bg-white/15 text-white hover:bg-white/25 backdrop-blur-sm'"
                            class="inline-flex items-center gap-2 rounded-full px-5 py-2 text-sm font-bold transition cursor-pointer"
                        >
                            <span>Cars Rental</span>
                            <span class="hidden sm:inline text-[11px] font-semibold opacity-75">(Driver Included)</span>
                        </button>
                    </div>

                    {{-- TOURS SEARCH FORM --}}
                    <form
                        x-show="searchTab === 'tours'"
                        method="GET"
                        action="{{ route('tours.index') }}"
                        class="rounded-2xl lg:rounded-full bg-white text-slate-900 shadow-2xl border border-slate-200/80 p-3 lg:p-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 lg:gap-0 items-center"
                    >
                        <input type="hidden" name="region" :value="selectedRegion">
                        <input type="hidden" name="destination" :value="selectedDestination">

                        {{-- Location Dropdown --}}
                        <div class="relative lg:col-span-4 px-3 py-1.5 lg:border-r lg:border-slate-200" @click.outside="locationOpen = false">
                            <label for="hero-tour-location" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Location</label>
                            <div class="flex items-center gap-1">
                                <input
                                    id="hero-tour-location"
                                    type="text"
                                    name="q"
                                    autocomplete="off"
                                    x-model="locationQuery"
                                    @focus="locationOpen = true"
                                    @input="selectedRegion = ''; selectedDestination = ''; locationOpen = true"
                                    placeholder="Where are you going? (Hunza, Skardu, Swat...)"
                                    class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-900 placeholder:text-slate-400 focus:ring-0 focus:outline-none"
                                >
                                <button type="button" x-show="locationQuery.length > 0" @click="clearLocation()" class="text-xs text-slate-400 hover:text-slate-700 px-1" aria-label="Clear location">&times;</button>
                            </div>

                            {{-- Hierarchical Pakistan Region > Destination Picker --}}
                            <div
                                x-show="locationOpen"
                                x-transition
                                class="absolute left-0 top-full mt-3 z-50 w-full sm:w-80 max-h-72 overflow-y-auto rounded-2xl bg-white shadow-xl border border-slate-200 p-2 text-sm"
                                style="display: none;"
                            >
                                @foreach ($searchRegions as $region)
                                    <button
                                        type="button"
                                        @click="selectRegion('{{ $region->slug }}', '{{ addslashes($region->name) }}')"
                                        class="w-full text-left px-3 py-1.5 rounded-lg font-bold text-emerald-900 hover:bg-emerald-50 flex items-center justify-between"
                                    >
                                        <span>{{ $region->name }}</span>
                                        <span class="text-[10px] uppercase tracking-wider text-emerald-700">Region</span>
                                    </button>
                                    @foreach ($region->destinations as $dest)
                                        <button
                                            type="button"
                                            @click="selectDestination('{{ $dest->slug }}', '{{ addslashes($dest->name) }}')"
                                            class="w-full text-left pl-6 pr-3 py-1.5 rounded-lg text-slate-700 hover:bg-slate-100 flex items-center gap-2"
                                        >
                                            <span class="text-emerald-600">&bull;</span>
                                            <span>{{ $dest->name }}</span>
                                        </button>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>

                        {{-- Travel Date --}}
                        <div class="lg:col-span-2 px-3 py-1.5 lg:border-r lg:border-slate-200">
                            <label for="hero-tour-date" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Date</label>
                            <input
                                id="hero-tour-date"
                                type="date"
                                name="start_date"
                                min="{{ now()->toDateString() }}"
                                class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-800 focus:ring-0 focus:outline-none"
                            >
                        </div>

                        {{-- Travel Style / Category --}}
                        <div class="lg:col-span-2 px-3 py-1.5 lg:border-r lg:border-slate-200">
                            <label for="hero-tour-category" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Travel Style</label>
                            <select
                                id="hero-tour-category"
                                name="category"
                                class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-800 focus:ring-0 focus:outline-none"
                            >
                                <option value="">All Styles</option>
                                @foreach ($tourCategories as $catKey => $catLabel)
                                    <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Guests --}}
                        <div class="lg:col-span-2 px-3 py-1.5">
                            <label for="hero-tour-guests" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Guests</label>
                            <select
                                id="hero-tour-guests"
                                name="guests"
                                class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-800 focus:ring-0 focus:outline-none"
                            >
                                <option value="">Any Group Size</option>
                                @foreach ([1, 2, 3, 4, 6, 8, 10, 14] as $g)
                                    <option value="{{ $g }}">{{ $g }} {{ $g === 1 ? 'Traveler' : 'Travelers' }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Search CTA --}}
                        <div class="lg:col-span-2 sm:col-span-2 lg:pl-2">
                            <button
                                type="submit"
                                class="w-full rounded-xl lg:rounded-full bg-amber-600 hover:bg-amber-700 text-white font-bold text-sm px-6 py-3.5 shadow-md transition cursor-pointer"
                            >
                                Search Tours
                            </button>
                        </div>
                    </form>

                    {{-- CARS RENTAL (COMPANY FLEET) SEARCH FORM --}}
                    <form
                        x-show="searchTab === 'fleet'"
                        style="display: none;"
                        method="GET"
                        action="{{ route('fleet.index') }}"
                        class="rounded-2xl lg:rounded-full bg-white text-slate-900 shadow-2xl border border-slate-200/80 p-3 lg:p-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 lg:gap-0 items-center"
                    >
                        {{-- Route / Destination --}}
                        <div class="lg:col-span-3 px-3 py-1.5 lg:border-r lg:border-slate-200">
                            <label for="hero-fleet-dest" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Route / Region</label>
                            <select id="hero-fleet-dest" name="route" class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-800 focus:ring-0 focus:outline-none">
                                <option value="">All Pakistan Routes</option>
                                <option value="northern_highways">Karakoram / Hunza / Skardu</option>
                                <option value="high_altitude_4x4">Deosai / Fairy Meadows / Chitral 4x4</option>
                                <option value="city_intercity">Islamabad / Lahore / Swat Highway</option>
                            </select>
                        </div>

                        {{-- Pickup Date --}}
                        <div class="lg:col-span-2 px-3 py-1.5 lg:border-r lg:border-slate-200">
                            <label for="hero-fleet-start" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Pick-up Date</label>
                            <input id="hero-fleet-start" type="date" name="start_date" min="{{ now()->toDateString() }}" class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-800 focus:ring-0 focus:outline-none">
                        </div>

                        {{-- Fuel Plan --}}
                        <div class="lg:col-span-3 px-3 py-1.5 lg:border-r lg:border-slate-200">
                            <label for="hero-fleet-fuel" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Fuel Option (Driver Included)</label>
                            <select id="hero-fleet-fuel" name="fuel_mode" class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-800 focus:ring-0 focus:outline-none">
                                <option value="with_fuel">With Fuel + Driver Included</option>
                                <option value="without_fuel">Without Fuel + Driver Included</option>
                            </select>
                        </div>

                        {{-- Passengers --}}
                        <div class="lg:col-span-2 px-3 py-1.5">
                            <label for="hero-fleet-passengers" class="block text-[11px] font-bold uppercase tracking-wider text-emerald-800">Passengers</label>
                            <select id="hero-fleet-passengers" name="passengers" class="w-full border-0 bg-transparent p-0 text-sm font-medium text-slate-800 focus:ring-0 focus:outline-none">
                                <option value="">Any Capacity</option>
                                @foreach ([2, 4, 6, 10, 14] as $p)
                                    <option value="{{ $p }}">{{ $p }}+ Seats</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Search Fleet CTA --}}
                        <div class="lg:col-span-2 sm:col-span-2 lg:pl-2">
                            <button
                                type="submit"
                                class="w-full rounded-xl lg:rounded-full bg-amber-600 hover:bg-amber-700 text-white font-bold text-sm px-6 py-3.5 shadow-md transition cursor-pointer"
                            >
                                Search Cars
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- Secondary / Action CTAs --}}
            @if (! $showSearchBar || filled($config['primary_cta_label'] ?? null))
                <div class="flex flex-wrap items-center {{ $showSearchBar ? 'justify-center' : '' }} gap-3 pt-2">
                    @if (filled($config['primary_cta_label'] ?? null) && filled($config['primary_cta_href'] ?? null))
                        <x-ui.button href="{{ $config['primary_cta_href'] }}" variant="accent" size="lg">
                            {{ $config['primary_cta_label'] }}
                        </x-ui.button>
                    @endif
                    @if (filled($config['secondary_cta_label'] ?? null) && filled($config['secondary_cta_href'] ?? null))
                        <x-ui.button href="{{ $config['secondary_cta_href'] }}" variant="outline-light" size="lg">
                            {{ $config['secondary_cta_label'] }}
                        </x-ui.button>
                    @endif
                </div>
            @endif

            @if (! empty($config['stats']))
                <dl class="grid grid-cols-2 gap-4 pt-6 border-t border-white/15 sm:grid-cols-3 {{ $showSearchBar ? 'text-center' : '' }}">
                    @foreach ($config['stats'] as $stat)
                        <div>
                            <dt class="text-xs font-medium uppercase tracking-wider text-amber-300">{{ $stat['label'] ?? '' }}</dt>
                            <dd class="mt-1 text-lg font-bold text-white">{{ $stat['value'] ?? '' }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </div>

    {{-- Slider Prev / Next Arrows & Pagination Dots --}}
    @if (count($slides) > 1)
        <button
            type="button"
            @click="prevSlide()"
            aria-label="Previous hero slide"
            class="hidden md:flex absolute left-4 top-1/2 -translate-y-1/2 z-20 h-11 w-11 items-center justify-center rounded-full bg-black/35 hover:bg-black/60 text-white backdrop-blur-sm border border-white/20 transition cursor-pointer"
        >
            &larr;
        </button>
        <button
            type="button"
            @click="nextSlide()"
            aria-label="Next hero slide"
            class="hidden md:flex absolute right-4 top-1/2 -translate-y-1/2 z-20 h-11 w-11 items-center justify-center rounded-full bg-black/35 hover:bg-black/60 text-white backdrop-blur-sm border border-white/20 transition cursor-pointer"
        >
            &rarr;
        </button>

        <div class="absolute bottom-5 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2" role="tablist" aria-label="Hero slides">
            @foreach ($slides as $idx => $slide)
                <button
                    type="button"
                    @click="activeSlide = {{ $idx }}"
                    :class="activeSlide === {{ $idx }} ? 'w-8 bg-amber-400' : 'w-2.5 bg-white/50 hover:bg-white/80'"
                    class="h-2.5 rounded-full transition-all duration-300 cursor-pointer"
                    aria-label="Go to slide {{ $idx + 1 }}"
                ></button>
            @endforeach
        </div>
    @endif
</section>
