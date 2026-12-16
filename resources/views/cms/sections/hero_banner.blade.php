@php
    $heroClass = ($themeColorPreset['hero_class'] ?? null) ?: 'pp-hero-pattern';
    $slides = is_array($config['slides'] ?? null) ? array_values($config['slides']) : [];
    $showSearchBar = (bool) ($config['show_search_bar'] ?? false);
    $isFullViewportHero = $showSearchBar || $slides !== [];

    // Load live Pakistan regions & destinations for the hierarchical Location search dropdown when search bar is shown.
    $searchRegions = collect();
    if ($showSearchBar && \Illuminate\Support\Facades\Schema::hasTable('geo_regions')) {
        $searchRegions = \App\Modules\Destinations\Models\Region::query()
            ->where('is_active', true)
            ->with(['destinations' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('sort_order')
            ->get();
    }

    $tourCategories = \App\Modules\Tours\Models\Tour::TOUR_ONLY_CATEGORIES;
    $trekGrades = \App\Modules\Tours\Models\Tour::TREK_GRADES;
    $vehicleDrivetrains = \App\Modules\Fleet\Models\Vehicle::DRIVETRAINS;

    $firstSlide = $slides[0] ?? null;
    $firstMediaType = is_array($firstSlide) && ($firstSlide['media_type'] ?? 'image') === 'video' && filled($firstSlide['video_url'] ?? null)
        ? 'video'
        : 'image';
    $firstDesktopUrl = is_array($firstSlide)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($firstSlide['image_url'] ?? null, '/images/hero/hunza-karakoram.svg')
        : null;
    $firstVideoUrl = $firstMediaType === 'video' && is_array($firstSlide)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($firstSlide['video_url'] ?? null)
        : null;
@endphp

@if ($firstDesktopUrl || $firstVideoUrl)
    @push('head_meta')
        @if ($firstDesktopUrl)
            <link rel="preload" as="image" href="{{ $firstDesktopUrl }}" fetchpriority="high">
        @endif
        @if ($firstVideoUrl)
            <link rel="preload" as="video" href="{{ $firstVideoUrl }}" type="video/mp4">
        @endif
    @endpush
@endif

<section
    class="relative overflow-visible {{ $slides === [] ? $heroClass : 'bg-emerald-950' }} text-white {{ $isFullViewportHero ? 'min-h-[100svh] flex flex-col justify-between' : '' }} w-full"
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
            <div class="absolute inset-0 z-0 overflow-hidden" aria-hidden="true">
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
                            <div x-data="{ videoReady: false }" class="relative w-full h-full">
                                <picture class="block w-full h-full">
                                    <source media="(max-width: 767px)" srcset="{{ $slideMobile }}">
                                    <source media="(min-width: 768px)" srcset="{{ $slideDesktop }}">
                                    <img
                                        src="{{ $slideDesktop }}"
                                        alt="{{ $slide['location_badge'] ?? 'Precious Pakistan' }}"
                                        class="w-full h-full object-cover object-center"
                                        loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                                        fetchpriority="{{ $idx === 0 ? 'high' : 'low' }}"
                                        decoding="async"
                                    >
                                </picture>
                                <video
                                    @if ($idx === 0)
                                        src="{{ $slideVideo }}{{ $videoFrag }}"
                                        autoplay
                                    @else
                                        data-src="{{ $slideVideo }}{{ $videoFrag }}"
                                    @endif
                                    poster="{{ $slideDesktop }}"
                                    playsinline
                                    webkit-playsinline
                                    preload="{{ $idx === 0 ? 'auto' : 'none' }}"
                                    @if ($muteAudio) muted @endif
                                    @if ($trimEnd === null && $trimStart <= 0) loop @endif
                                    @loadeddata="videoReady = true"
                                    @playing="videoReady = true"
                                    :class="videoReady ? 'opacity-100' : 'opacity-0'"
                                    x-init="
                                        const vid = $el;
                                        const tStart = {{ $trimStart }};
                                        const tEnd = {{ $trimEnd !== null ? $trimEnd : 'null' }};
                                        const isMuted = {{ $muteAudio ? 'true' : 'false' }};
                                        const vol = {{ number_format($volumePct / 100, 2, '.', '') }};
                                        vid.muted = isMuted;
                                        vid.volume = isMuted ? 0 : vol;
                                        if (vid.readyState >= 2) { videoReady = true; }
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
                                        if ({{ $idx }} === 0 && vid.paused) {
                                            vid.play().catch(() => {});
                                        }
                                        $watch('activeSlide', (val) => {
                                            if (val === {{ $idx }}) {
                                                if (!vid.getAttribute('src') && vid.dataset.src) {
                                                    vid.src = vid.dataset.src;
                                                    vid.load();
                                                }
                                                vid.play().catch(() => {});
                                            } else {
                                                vid.pause();
                                            }
                                        });
                                    "
                                    class="absolute inset-0 w-full h-full object-cover object-center transition-opacity duration-300"
                                ></video>
                            </div>
                        @else
                            <picture class="block w-full h-full">
                                <source media="(max-width: 767px)" srcset="{{ $slideMobile }}">
                                <source media="(min-width: 768px)" srcset="{{ $slideDesktop }}">
                                <img
                                    src="{{ $slideDesktop }}"
                                    alt="{{ $slide['location_badge'] ?? 'Precious Pakistan' }}"
                                    class="w-full h-full object-cover object-center"
                                    loading="{{ $idx === 0 ? 'eager' : 'lazy' }}"
                                    fetchpriority="{{ $idx === 0 ? 'high' : 'low' }}"
                                    decoding="async"
                                >
                            </picture>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Clean Minimalist Center Hero Block --}}
        <div class="relative z-10 flex-1 flex items-center mx-auto w-full max-w-7xl px-4 {{ $showSearchBar ? 'pt-28 pb-8 sm:pt-36 sm:pb-12' : ($slides !== [] ? 'pt-28 pb-20 sm:pt-36 sm:pb-28' : 'pt-28 pb-14 sm:pt-36 sm:pb-16') }} sm:px-6 lg:px-8">
            <div class="mx-auto max-w-4xl text-center space-y-5">
                @if (! $showSearchBar && filled($config['badge'] ?? null))
                    <div>
                        <x-ui.badge tone="amber" class="shadow-sm">{{ $config['badge'] }}</x-ui.badge>
                    </div>
                @endif
                <h1 class="text-4xl font-extrabold tracking-tight text-white sm:text-5xl lg:text-6xl lg:leading-[1.1] drop-shadow-[0_2px_12px_rgba(0,0,0,0.75)]">
                    {{ $config['heading'] ?? 'Precious Pakistan' }}
                </h1>

                @if (filled($config['subheading'] ?? null))
                    <p class="text-base leading-relaxed text-white sm:text-xl drop-shadow-[0_2px_10px_rgba(0,0,0,0.75)] mx-auto max-w-2xl">
                        {{ $config['subheading'] }}
                    </p>
                @endif

                @if (! $showSearchBar && (filled($config['primary_cta_label'] ?? null) || filled($config['secondary_cta_label'] ?? null)))
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        @if (filled($config['primary_cta_label'] ?? null) && filled($config['primary_cta_href'] ?? null))
                            <a href="{{ $config['primary_cta_href'] }}" class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-[oklch(0.73_0.16_88.41)] bg-transparent hover:bg-amber-600 hover:border-amber-600 px-6 py-3 text-base font-semibold text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200">
                                {{ $config['primary_cta_label'] }}
                            </a>
                        @endif
                        @if (filled($config['secondary_cta_label'] ?? null) && filled($config['secondary_cta_href'] ?? null))
                            <a href="{{ $config['secondary_cta_href'] }}" class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-[oklch(0.73_0.16_88.41)] bg-transparent hover:bg-emerald-800 hover:border-emerald-800 px-6 py-3 text-base font-semibold text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200">
                                {{ $config['secondary_cta_label'] }}
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        {{-- Slider Prev / Next Arrows --}}
        @if (count($slides) > 1)
            <button
                type="button"
                @click="prevSlide()"
                aria-label="Previous hero slide"
                class="hidden md:flex absolute left-4 top-1/2 -translate-y-1/2 z-20 h-11 w-11 items-center justify-center rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-emerald-800 hover:border-emerald-800 transition-colors duration-200 cursor-pointer"
            >
                &larr;
            </button>
            <button
                type="button"
                @click="nextSlide()"
                aria-label="Next hero slide"
                class="hidden md:flex absolute right-4 top-1/2 -translate-y-1/2 z-20 h-11 w-11 items-center justify-center rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-emerald-800 hover:border-emerald-800 transition-colors duration-200 cursor-pointer"
            >
                &rarr;
            </button>
        @endif

        {{-- Bottom-Anchored Transparent 3-Tab Search Bar --}}
        @if ($showSearchBar)
            <div class="relative z-20 mx-auto w-full max-w-5xl px-4 pb-8 pt-2 sm:px-6 lg:px-8 sm:pb-10 space-y-3">
                {{-- 3 Service Tabs: Tours | Treks | Car Rentals --}}
                <div class="flex flex-wrap items-center justify-center gap-2" role="tablist" aria-label="Search service type">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="searchTab === 'tours'"
                        @click="searchTab = 'tours'"
                        :class="searchTab === 'tours' ? 'bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-amber-600 hover:border-amber-600 ring-1 ring-amber-500/70' : 'bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-emerald-800 hover:border-emerald-800'"
                        class="inline-flex items-center gap-2 rounded-md px-5 py-2 text-sm font-bold drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 cursor-pointer"
                    >
                        <span x-show="searchTab === 'tours'" class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span>Tours</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="searchTab === 'treks'"
                        @click="searchTab = 'treks'"
                        :class="searchTab === 'treks' ? 'bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-amber-600 hover:border-amber-600 ring-1 ring-amber-500/70' : 'bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-emerald-800 hover:border-emerald-800'"
                        class="inline-flex items-center gap-2 rounded-md px-5 py-2 text-sm font-bold drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 cursor-pointer"
                    >
                        <span x-show="searchTab === 'treks'" class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span>Treks</span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="searchTab === 'fleet'"
                        @click="searchTab = 'fleet'"
                        :class="searchTab === 'fleet' ? 'bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-amber-600 hover:border-amber-600 ring-1 ring-amber-500/70' : 'bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-emerald-800 hover:border-emerald-800'"
                        class="inline-flex items-center gap-2 rounded-md px-5 py-2 text-sm font-bold drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 cursor-pointer"
                    >
                        <span x-show="searchTab === 'fleet'" class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                        <span>Car Rentals</span>
                    </button>
                </div>

                {{-- FORM 1: TOURS SEARCH --}}
                <form
                    x-show="searchTab === 'tours'"
                    method="GET"
                    action="{{ route('tours.index') }}"
                    class="rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white p-3 lg:p-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 lg:gap-0 items-center text-left"
                >
                    <input type="hidden" name="region" :value="selectedRegion">
                    <input type="hidden" name="destination" :value="selectedDestination">

                    {{-- Location Dropdown --}}
                    <div class="relative lg:col-span-4 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]" @click.outside="locationOpen = false">
                        <label for="hero-tour-location" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Location</label>
                        <div class="flex items-center gap-1">
                            <input
                                id="hero-tour-location"
                                type="text"
                                name="q"
                                autocomplete="off"
                                x-model="locationQuery"
                                @focus="locationOpen = true"
                                @input="selectedRegion = ''; selectedDestination = ''; locationOpen = true"
                                placeholder="Where are you going? (Hunza, Skardu...)"
                                class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none"
                            >
                            <button type="button" x-show="locationQuery.length > 0" @click="clearLocation()" class="text-xs text-white hover:text-amber-400 px-1 cursor-pointer drop-shadow-[0_1px_3px_rgba(0,0,0,0.9)]" aria-label="Clear location">&times;</button>
                        </div>

                        {{-- Hierarchical Pakistan Region > Destination Picker --}}
                        <div
                            x-show="locationOpen"
                            x-transition
                            class="absolute left-0 top-full mt-3 z-50 w-full sm:w-80 max-h-72 overflow-y-auto rounded-md bg-zinc-900/95 backdrop-blur-md text-white shadow-2xl border border-[oklch(0.73_0.16_88.41)] p-2 text-sm"
                            style="display: none;"
                        >
                            @foreach ($searchRegions as $region)
                                <button
                                    type="button"
                                    @click="selectRegion('{{ $region->slug }}', '{{ addslashes($region->name) }}')"
                                    class="w-full text-left px-3 py-1.5 rounded font-bold text-white hover:bg-emerald-800 flex items-center justify-between cursor-pointer"
                                >
                                    <span>{{ $region->name }}</span>
                                    <span class="text-[10px] uppercase tracking-wider text-amber-400">Region</span>
                                </button>
                                @foreach ($region->destinations as $dest)
                                    <button
                                        type="button"
                                        @click="selectDestination('{{ $dest->slug }}', '{{ addslashes($dest->name) }}')"
                                        class="w-full text-left pl-6 pr-3 py-1.5 rounded text-white/95 hover:bg-amber-600/80 flex items-center gap-2 cursor-pointer"
                                    >
                                        <span class="text-amber-400">&bull;</span>
                                        <span>{{ $dest->name }}</span>
                                    </button>
                                @endforeach
                            @endforeach
                        </div>
                    </div>

                    {{-- Travel Date --}}
                    <div class="lg:col-span-2 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]">
                        <label for="hero-tour-date" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Date</label>
                        <input
                            id="hero-tour-date"
                            type="date"
                            name="start_date"
                            min="{{ now()->toDateString() }}"
                            class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none"
                        >
                    </div>

                    {{-- Travel Style / Category --}}
                    <div class="lg:col-span-2 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]">
                        <label for="hero-tour-category" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Travel Style</label>
                        <select
                            id="hero-tour-category"
                            name="category"
                            class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none"
                        >
                            <option value="" class="bg-zinc-900 text-white">All Tours</option>
                            @foreach ($tourCategories as $catKey => $catLabel)
                                <option value="{{ $catKey }}" class="bg-zinc-900 text-white">{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Guests --}}
                    <div class="lg:col-span-2 px-3 py-1.5">
                        <label for="hero-tour-guests" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Guests</label>
                        <select
                            id="hero-tour-guests"
                            name="guests"
                            class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none"
                        >
                            <option value="" class="bg-zinc-900 text-white">Any Group Size</option>
                            @foreach ([1, 2, 3, 4, 6, 8, 10, 14] as $g)
                                <option value="{{ $g }}" class="bg-zinc-900 text-white">{{ $g }} {{ $g === 1 ? 'Traveler' : 'Travelers' }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Search Tours CTA --}}
                    <div class="lg:col-span-2 sm:col-span-2 lg:pl-2">
                        <button
                            type="submit"
                            class="w-full rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-amber-600 hover:border-amber-600 hover:text-white font-bold text-sm px-6 py-3 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 cursor-pointer"
                        >
                            Search Tours
                        </button>
                    </div>
                </form>

                {{-- FORM 2: TREKS SEARCH --}}
                <form
                    x-show="searchTab === 'treks'"
                    style="display: none;"
                    method="GET"
                    action="{{ route('treks.index') }}"
                    class="rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white p-3 lg:p-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 lg:gap-0 items-center text-left"
                >
                    {{-- Trek Keyword --}}
                    <div class="lg:col-span-4 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]">
                        <label for="hero-trek-q" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Trek / Peak</label>
                        <input
                            id="hero-trek-q"
                            type="text"
                            name="q"
                            autocomplete="off"
                            placeholder="K2, Rakaposhi, Patundas, Karomber..."
                            class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none"
                        >
                    </div>

                    {{-- Region --}}
                    <div class="lg:col-span-3 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]">
                        <label for="hero-trek-region" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Region</label>
                        <select
                            id="hero-trek-region"
                            name="region"
                            class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none"
                        >
                            <option value="" class="bg-zinc-900 text-white">All Mountain Regions</option>
                            @foreach ($searchRegions as $region)
                                <option value="{{ $region->slug }}" class="bg-zinc-900 text-white">{{ $region->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Trek Grade --}}
                    <div class="lg:col-span-3 px-3 py-1.5">
                        <label for="hero-trek-grade" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Trek Grade</label>
                        <select
                            id="hero-trek-grade"
                            name="grade"
                            class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none"
                        >
                            <option value="" class="bg-zinc-900 text-white">All Trek Grades</option>
                            @foreach ($trekGrades as $gKey => $gLabel)
                                <option value="{{ $gKey }}" class="bg-zinc-900 text-white">{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Search Treks CTA --}}
                    <div class="lg:col-span-2 sm:col-span-2 lg:pl-2">
                        <button
                            type="submit"
                            class="w-full rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-amber-600 hover:border-amber-600 hover:text-white font-bold text-sm px-6 py-3 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 cursor-pointer"
                        >
                            Search Treks
                        </button>
                    </div>
                </form>

                {{-- FORM 3: CAR RENTALS (COMPANY FLEET) SEARCH --}}
                <form
                    x-show="searchTab === 'fleet'"
                    style="display: none;"
                    method="GET"
                    action="{{ route('fleet.index') }}"
                    class="rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white p-3 lg:p-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 lg:gap-0 items-center text-left"
                >
                    {{-- Route / Destination --}}
                    <div class="lg:col-span-3 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]">
                        <label for="hero-fleet-dest" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Route / Region</label>
                        <select id="hero-fleet-dest" name="route" class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none">
                            <option value="" class="bg-zinc-900 text-white">All Pakistan Routes</option>
                            <option value="karakoram" class="bg-zinc-900 text-white">Karakoram / Hunza / Skardu</option>
                            <option value="high_altitude_4x4" class="bg-zinc-900 text-white">Deosai / Fairy Meadows / 4x4</option>
                            <option value="highway" class="bg-zinc-900 text-white">Islamabad / Lahore / Swat</option>
                        </select>
                    </div>

                    {{-- Transmission --}}
                    <div class="lg:col-span-2 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]">
                        <label for="hero-fleet-transmission" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Transmission</label>
                        <select id="hero-fleet-transmission" name="transmission" class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none">
                            <option value="" class="bg-zinc-900 text-white">Auto &amp; Manual</option>
                            <option value="automatic" class="bg-zinc-900 text-white">Automatic</option>
                            <option value="manual" class="bg-zinc-900 text-white">Manual</option>
                        </select>
                    </div>

                    {{-- Drive / 4x4 --}}
                    <div class="lg:col-span-3 px-3 py-1.5 lg:border-r lg:border-[oklch(0.73_0.16_88.41)]">
                        <label for="hero-fleet-drivetrain" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Drive / 4x4</label>
                        <select id="hero-fleet-drivetrain" name="drivetrain" class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none">
                            <option value="" class="bg-zinc-900 text-white">All Drivetrains</option>
                            @foreach ($vehicleDrivetrains as $dKey => $dLabel)
                                <option value="{{ $dKey }}" class="bg-zinc-900 text-white">{{ $dLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Passengers --}}
                    <div class="lg:col-span-2 px-3 py-1.5">
                        <label for="hero-fleet-passengers" class="block text-[11px] font-bold uppercase tracking-wider text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)]">Passengers</label>
                        <select id="hero-fleet-passengers" name="passengers" class="w-full border-0 bg-transparent p-0 text-sm font-semibold text-white placeholder:text-white/90 [color-scheme:dark] drop-shadow-[0_1px_4px_rgba(0,0,0,0.95)] focus:ring-0 focus:outline-none">
                            <option value="" class="bg-zinc-900 text-white">Any Capacity</option>
                            @foreach ([2, 4, 6, 8, 12, 20] as $p)
                                <option value="{{ $p }}" class="bg-zinc-900 text-white">{{ $p }}+ Persons</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Search Cars CTA --}}
                    <div class="lg:col-span-2 sm:col-span-2 lg:pl-2">
                        <button
                            type="submit"
                            class="w-full rounded-md bg-transparent border-2 border-[oklch(0.73_0.16_88.41)] text-white hover:bg-amber-600 hover:border-amber-600 hover:text-white font-bold text-sm px-6 py-3 drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200 cursor-pointer"
                        >
                            Search Cars
                        </button>
                    </div>
                </form>

                {{-- Action CTAs centered below the search bar --}}
                @if (filled($config['primary_cta_label'] ?? null) || filled($config['secondary_cta_label'] ?? null))
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        @if (filled($config['primary_cta_label'] ?? null) && filled($config['primary_cta_href'] ?? null))
                            <a href="{{ $config['primary_cta_href'] }}" class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-[oklch(0.73_0.16_88.41)] bg-transparent hover:bg-amber-600 hover:border-amber-600 px-6 py-3 text-base font-semibold text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200">
                                {{ $config['primary_cta_label'] }}
                            </a>
                        @endif
                        @if (filled($config['secondary_cta_label'] ?? null) && filled($config['secondary_cta_href'] ?? null))
                            <a href="{{ $config['secondary_cta_href'] }}" class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-[oklch(0.73_0.16_88.41)] bg-transparent hover:bg-emerald-800 hover:border-emerald-800 px-6 py-3 text-base font-semibold text-white drop-shadow-[0_1px_4px_rgba(0,0,0,0.85)] transition-colors duration-200">
                                {{ $config['secondary_cta_label'] }}
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        {{-- Slider Pagination Dots --}}
        @if (count($slides) > 1)
            <div class="{{ $showSearchBar ? 'relative z-20 flex items-center justify-center gap-2 pb-4' : 'absolute bottom-5 left-1/2 -translate-x-1/2 z-20 flex items-center gap-2' }}" role="tablist" aria-label="Hero slides">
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
