@extends('layouts.public')

@section('title', $tour->seo_title ?: $tour->title.' — Precious Pakistan')
@section('meta_description', $tour->seo_description ?: $tour->summary)

@push('head_meta')
    <link rel="canonical" href="{{ $tour->canonical_url ?: $tour->publicUrl() }}">
    @if ($tour->noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
@endpush

@section('content')
    <section class="relative overflow-hidden bg-emerald-950 text-white">
        <div class="absolute inset-0 z-0 opacity-45" aria-hidden="true">
            <x-ui.responsive-picture
                :desktop="$tour->hero_image_url"
                :mobile="$tour->hero_image_mobile_url"
                :alt="$tour->title"
                fallback-desktop="/images/samples/desktop/tour-hunza.svg"
                fallback-mobile="/images/samples/mobile/tour-hunza.svg"
                :eager="true"
            />
        </div>
        <div class="absolute inset-0 z-0 bg-gradient-to-t from-emerald-950 via-emerald-950/65 to-emerald-950/60" aria-hidden="true"></div>
        <div class="relative z-10 mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <nav aria-label="Breadcrumb" class="text-xs font-medium text-emerald-200 flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('tours.index') }}" class="hover:text-white">Tours</a>
                <span aria-hidden="true">/</span>
                <span class="text-white">{{ $tour->title }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge tone="dark">{{ \App\Modules\Tours\Models\Tour::CATEGORIES[$tour->category] ?? ucfirst($tour->category) }}</x-ui.badge>
                <x-ui.badge tone="dark">{{ $tour->code }}</x-ui.badge>
                @if ($tour->is_sample_content)
                    <x-ui.badge tone="demo">Sample Tour Package</x-ui.badge>
                @endif
                @if ($tour->supports_nomad_addon)
                    <x-ui.badge tone="amber">Digital Nomad Eligible</x-ui.badge>
                @endif
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">{{ $tour->title }}</h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">{{ $tour->summary }}</p>

            <dl class="grid grid-cols-2 gap-4 pt-4 border-t border-white/15 sm:grid-cols-4 max-w-3xl">
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Duration</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $tour->duration_days }} Days / {{ $tour->duration_nights }} Nights</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Group Size</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $tour->min_guests }}–{{ $tour->max_guests }} Travelers</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Difficulty</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ \App\Modules\Tours\Models\Tour::DIFFICULTIES[$tour->difficulty] ?? ucfirst($tour->difficulty) }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Pickup / Dropoff</dt>
                    <dd class="mt-0.5 text-xs font-semibold text-white">{{ $tour->pickup_location ?: 'Islamabad' }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @php
        $activeTiers = $tour->packageTiers->where('is_active', true)->values();
        $tiersPayload = $activeTiers->mapWithKeys(fn ($t): array => [
            $t->tier_key => [
                'key' => $t->tier_key,
                'label' => $t->label,
                'tagline' => $t->tagline,
                'pkr' => (float) ($t->price_per_person_pkr ?? 0),
                'usd' => (float) ($t->price_per_person_usd ?? 0),
                'extra_room_pkr' => (float) ($t->extra_room_supplement_pkr ?? 0),
                'extra_room_usd' => (float) ($t->extra_room_supplement_usd ?? 0),
                'flight_pkr' => (float) ($t->flight_supplement_pkr ?? 0),
                'flight_usd' => (float) ($t->flight_supplement_usd ?? 0),
                'vehicle' => $t->included_vehicle_label,
                'highlights' => $t->highlights ?? [],
            ],
        ])->all();
        $defaultTierKey = $activeTiers->first()?->tier_key ?? '';
        $departureCities = is_array($tour->departure_cities) ? array_values(array_filter($tour->departure_cities)) : [];
        $dayNumbersList = $tour->itineraryDays->pluck('day_number')->values()->all();
    @endphp

    <section
        class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 grid grid-cols-1 gap-8 lg:grid-cols-12"
        x-data="{
            tiers: @js($tiersPayload),
            selectedTier: @js($defaultTierKey),
            guests: {{ (int) max(2, $tour->min_guests) }},
            minGuests: {{ (int) $tour->min_guests }},
            maxGuests: {{ (int) $tour->max_guests }},
            rooms: {{ (int) ceil(max(2, $tour->min_guests) / 2) }},
            roomsManual: false,
            currency: 'PKR',
            travelMode: 'by_road',
            departureCity: @js($departureCities[0] ?? ''),
            startDate: @js(now()->addDays(max(7, $tour->booking_lead_days))->toDateString()),
            openDays: @js($dayNumbersList !== [] ? [$dayNumbersList[0]] : []),
            allDays: @js($dayNumbersList),
            get currentTier() {
                return this.tiers[this.selectedTier] || null;
            },
            get defaultRooms() {
                return Math.max(1, Math.ceil((parseInt(this.guests, 10) || 1) / 2));
            },
            syncGuests() {
                let g = parseInt(this.guests, 10) || this.minGuests;
                if (g < this.minGuests) g = this.minGuests;
                if (g > this.maxGuests) g = this.maxGuests;
                this.guests = g;
                if (!this.roomsManual) {
                    this.rooms = this.defaultRooms;
                }
            },
            setRoomsManual(val) {
                this.roomsManual = true;
                this.rooms = Math.max(1, parseInt(val, 10) || 1);
            },
            resetRooms() {
                this.roomsManual = false;
                this.rooms = this.defaultRooms;
            },
            get extraRooms() {
                return Math.max(0, (parseInt(this.rooms, 10) || 1) - this.defaultRooms);
            },
            get unitPrice() {
                if (!this.currentTier) return 0;
                return this.currency === 'USD' ? (this.currentTier.usd || 0) : (this.currentTier.pkr || 0);
            },
            get extraRoomUnit() {
                if (!this.currentTier) return 0;
                return this.currency === 'USD' ? (this.currentTier.extra_room_usd || 0) : (this.currentTier.extra_room_pkr || 0);
            },
            get flightUnit() {
                if (!this.currentTier || this.travelMode !== 'by_air') return 0;
                return this.currency === 'USD' ? (this.currentTier.flight_usd || 0) : (this.currentTier.flight_pkr || 0);
            },
            get baseTotal() {
                return this.unitPrice * (parseInt(this.guests, 10) || 1);
            },
            get extraRoomTotal() {
                return this.extraRoomUnit * this.extraRooms;
            },
            get flightTotal() {
                return this.flightUnit * (parseInt(this.guests, 10) || 1);
            },
            get grandTotal() {
                return this.baseTotal + this.extraRoomTotal + this.flightTotal;
            },
            get effectivePerPerson() {
                const g = parseInt(this.guests, 10) || 1;
                return this.grandTotal / g;
            },
            fmt(amount) {
                const n = Number(amount || 0);
                if (this.currency === 'USD') {
                    return 'USD ' + n.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                }
                return 'PKR ' + Math.round(n).toLocaleString('en-US');
            },
            toggleDay(dayNum) {
                if (this.openDays.includes(dayNum)) {
                    this.openDays = this.openDays.filter(d => d !== dayNum);
                } else {
                    this.openDays.push(dayNum);
                }
            },
            expandAll() {
                this.openDays = [...this.allDays];
            },
            collapseAll() {
                this.openDays = [];
            },
            get bookingUrl() {
                const params = new URLSearchParams({
                    tier: this.selectedTier,
                    start_date: this.startDate,
                    guests: String(this.guests),
                    rooms: String(this.rooms),
                    travel_mode: this.travelMode,
                    departure_city: this.departureCity,
                    currency: this.currency,
                });
                return @js(route('bookings.create', ['slug' => $tour->slug])) + '?' + params.toString();
            }
        }"
    >
        <div class="lg:col-span-8 space-y-8">
            {{-- Overview & Highlights --}}
            <x-ui.card class="space-y-5">
                <h2 class="text-2xl font-bold text-slate-900">Tour Overview</h2>
                <div class="space-y-3 text-sm leading-relaxed text-slate-700 [&_h3]:text-base [&_h3]:font-bold [&_ul]:list-disc [&_ul]:pl-5">
                    {!! $tour->description_html !!}
                </div>

                @if (! empty($tour->highlights))
                    <div class="border-t border-slate-100 pt-4 space-y-2">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-emerald-800">Key Highlights</h3>
                        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 text-sm text-slate-700">
                            @foreach ($tour->highlights as $highlight)
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-emerald-700" aria-hidden="true"></span>
                                    <span>{{ $highlight }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-ui.card>

            {{-- Package Tiers Comparison (Deluxe / Luxury / Premium) --}}
            @if ($activeTiers->isNotEmpty())
                <x-ui.card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-bold text-slate-900">Choose Your Package Tier</h2>
                            <p class="text-xs text-slate-600">Select Deluxe, Luxury, or Premium to view each day’s hotel assignments and live package calculation.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach ($activeTiers as $tier)
                            <button
                                type="button"
                                @click="selectedTier = '{{ $tier->tier_key }}'"
                                :class="selectedTier === '{{ $tier->tier_key }}'
                                    ? 'border-amber-600 bg-amber-50/60 ring-2 ring-amber-600/20'
                                    : 'border-slate-200 bg-white hover:border-amber-600/50'"
                                class="rounded-xl border p-4 text-left transition space-y-2 cursor-pointer"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-extrabold text-emerald-950">{{ $tier->label }}</span>
                                    <span
                                        x-show="selectedTier === '{{ $tier->tier_key }}'"
                                        class="rounded-full bg-amber-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white"
                                    >Selected</span>
                                </div>
                                <p class="text-lg font-extrabold text-emerald-800">
                                    <span x-text="currency === 'USD' && {{ (float) ($tier->price_per_person_usd ?? 0) }} > 0 ? 'USD ' + Number({{ (float) ($tier->price_per_person_usd ?? 0) }}).toLocaleString('en-US') : 'PKR ' + Math.round({{ (float) ($tier->price_per_person_pkr ?? 0) }}).toLocaleString('en-US')"></span>
                                    <span class="text-xs font-medium text-slate-500">/ person</span>
                                </p>
                                @if ($tier->tagline)
                                    <p class="text-xs text-slate-600">{{ $tier->tagline }}</p>
                                @endif
                                @if ($tier->included_vehicle_label)
                                    <p class="text-[11px] font-semibold text-slate-700">Transport: {{ $tier->included_vehicle_label }}</p>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            {{-- Chronological Day-by-Day Expandable Itinerary with Per-Day Tier Hotels --}}
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-2xl font-bold text-slate-900">Day-by-Day Itinerary &amp; Daily Hotels</h2>
                    <div class="flex items-center gap-2 text-xs font-semibold">
                        <button type="button" @click="expandAll()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                            Expand All
                        </button>
                        <button type="button" @click="collapseAll()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-slate-700 hover:bg-slate-50">
                            Collapse All
                        </button>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach ($tour->itineraryDays as $day)
                        @php
                            $dayHotelsByTier = $day->dayHotels->groupBy('tier_key');
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                            <button
                                type="button"
                                @click="toggleDay({{ (int) $day->day_number }})"
                                class="w-full flex items-center justify-between gap-3 px-5 py-4 text-left hover:bg-slate-50/80 transition"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-xs font-bold text-white">
                                        D{{ $day->day_number }}
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-base sm:text-lg font-bold text-slate-900 truncate">{{ $day->title }}</h3>
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 mt-0.5">
                                            @if ($day->destination)
                                                <span class="font-semibold text-emerald-800">{{ $day->destination->name }}</span>
                                            @endif
                                            @if ($day->meals_included)
                                                <span>Meals: {{ $day->meals_included }}</span>
                                            @endif
                                            @if ($day->travel_distance_km)
                                                <span>~{{ $day->travel_distance_km }} km</span>
                                            @endif
                                            @if ($day->altitude_meters)
                                                <span>~{{ number_format($day->altitude_meters) }} m</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <span
                                    class="text-emerald-800 text-xl font-bold leading-none shrink-0"
                                    x-text="openDays.includes({{ (int) $day->day_number }}) ? '−' : '+'"
                                    aria-hidden="true"
                                >+</span>
                            </button>

                            <div
                                x-show="openDays.includes({{ (int) $day->day_number }})"
                                x-cloak
                                class="border-t border-slate-100 px-5 py-4 space-y-4 bg-white"
                            >
                                @if (filled($day->description_html))
                                    <div class="text-sm leading-relaxed text-slate-700 space-y-2 [&_ul]:list-disc [&_ul]:pl-5">
                                        {!! $day->description_html !!}
                                    </div>
                                @endif

                                @if ($dayHotelsByTier->isNotEmpty())
                                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2.5">
                                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">
                                            Overnight Stay — <span x-text="currentTier ? currentTier.label : 'Selected Tier'"></span>
                                        </p>
                                        @foreach ($dayHotelsByTier as $tierKey => $assignments)
                                            <div x-show="selectedTier === '{{ $tierKey }}'" class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                                @foreach ($assignments as $dh)
                                                    @if ($dh->hotel)
                                                        <div class="rounded-lg border {{ $dh->is_primary ? 'border-emerald-300 bg-white' : 'border-slate-200 bg-white/80' }} p-3 space-y-1">
                                                            <div class="flex items-center justify-between gap-2">
                                                                <a href="{{ $dh->hotel->publicInfoUrl() }}" class="text-sm font-bold text-slate-900 hover:text-emerald-800">
                                                                    {{ $dh->hotel->name }}
                                                                </a>
                                                                <x-ui.badge tone="{{ $dh->is_primary ? 'emerald' : 'slate' }}">
                                                                    {{ $dh->is_primary ? 'Included' : 'Alternative' }}
                                                                </x-ui.badge>
                                                            </div>
                                                            <p class="text-xs text-slate-600">
                                                                {{ $dh->hotel->destination?->name }}
                                                                @if ($dh->roomType)
                                                                    &bull; {{ $dh->roomType->name }}
                                                                @endif
                                                            </p>
                                                            @if ($dh->notes)
                                                                <p class="text-[11px] text-slate-500">{{ $dh->notes }}</p>
                                                            @endif
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Overnight Tour Stays & Tour-Only Hotel Options --}}
            @if ($tour->stays->isNotEmpty())
                <x-ui.card class="space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-xl font-bold text-slate-900">Overnight Stops &amp; Tour-Only Hotel Options</h2>
                        <x-ui.badge tone="slate">External Verification Required</x-ui.badge>
                    </div>
                    <p class="text-xs text-slate-600">
                        Hotels below are offered exclusively as accommodation options within this tour. Our booking officers externally verify room availability before final confirmation.
                        @if ($tour->includes_base_accommodation)
                            <strong>Base package includes standard lodging; selecting an upgrade charges only the rate difference.</strong>
                        @endif
                    </p>
                    <div class="space-y-4">
                        @foreach ($tour->stays as $stay)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-bold text-slate-900">{{ $stay->destination?->name }}</p>
                                    <p class="text-xs font-semibold text-emerald-800">
                                        Check-in Day {{ $stay->check_in_day }} &bull; {{ $stay->nights_count }} {{ \Illuminate\Support\Str::plural('night', $stay->nights_count) }}
                                    </p>
                                </div>
                                @if ($stay->notes)
                                    <p class="text-xs text-slate-600">{{ $stay->notes }}</p>
                                @endif

                                @if ($stay->stayHotels->isNotEmpty())
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 pt-1">
                                        @foreach ($stay->stayHotels as $stayHotel)
                                            @if ($stayHotel->hotel)
                                                <div class="rounded-lg border border-slate-200 bg-white p-3.5 space-y-2">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <a href="{{ $stayHotel->hotel->publicInfoUrl() }}" class="text-sm font-bold text-slate-900 hover:text-emerald-800">
                                                            {{ $stayHotel->hotel->name }}
                                                        </a>
                                                        <x-ui.badge tone="{{ $stayHotel->option_type === 'default' ? 'emerald' : 'amber' }}">
                                                            {{ ucfirst($stayHotel->option_type) }}
                                                        </x-ui.badge>
                                                    </div>
                                                    @if ($stayHotel->hotel->roomTypes->isNotEmpty())
                                                        <ul class="space-y-1 text-xs text-slate-600">
                                                            @foreach ($stayHotel->hotel->roomTypes as $rt)
                                                                @php
                                                                    $firstRate = $rt->rates->first();
                                                                @endphp
                                                                <li>
                                                                    <strong>{{ $rt->name }}</strong> (max {{ $rt->max_occupancy }})
                                                                    @if ($firstRate && $firstRate->nightly_rate_pkr)
                                                                        &mdash; PKR {{ number_format((float) $firstRate->nightly_rate_pkr, 0) }}/night
                                                                    @endif
                                                                </li>
                                                            @endforeach
                                                        </ul>
                                                    @endif
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            {{-- Inclusions & Exclusions --}}
            @if (! empty($tour->inclusions) || ! empty($tour->exclusions))
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <x-ui.card class="space-y-3">
                        <h2 class="text-lg font-bold text-emerald-900">What’s Included</h2>
                        <ul class="space-y-2 text-sm text-slate-700">
                            @foreach ($tour->inclusions ?? [] as $inc)
                                <li>&check; {{ $inc }}</li>
                            @endforeach
                        </ul>
                    </x-ui.card>

                    <x-ui.card class="space-y-3">
                        <h2 class="text-lg font-bold text-slate-900">Not Included</h2>
                        <ul class="space-y-2 text-sm text-slate-600">
                            @foreach ($tour->exclusions ?? [] as $exc)
                                <li>&times; {{ $exc }}</li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                </div>
            @endif

            {{-- FAQs --}}
            @if (! empty($tour->faqs))
                <div class="space-y-3">
                    <h2 class="text-2xl font-bold text-slate-900">Tour FAQs</h2>
                    <div class="divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
                        @foreach ($tour->faqs as $faq)
                            <details class="group p-5">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-slate-900">
                                    <span>{{ $faq['question'] ?? '' }}</span>
                                    <span class="text-emerald-800 text-xl leading-none" aria-hidden="true">+</span>
                                </summary>
                                <div class="mt-3 text-sm leading-relaxed text-slate-700">
                                    {!! $faq['answer_html'] ?? '' !!}
                                </div>
                            </details>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- Sidebar: Interactive Package Calculator (Deluxe/Luxury/Premium) & Booking Entry --}}
        <aside class="lg:col-span-4 space-y-6">
            <x-ui.card class="sticky top-20 space-y-5">
                @if ($activeTiers->isNotEmpty())
                    <div class="space-y-1">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Package Price Calculator</span>
                        <div class="flex items-baseline justify-between gap-2">
                            <p class="text-2xl font-extrabold text-slate-900" x-text="fmt(grandTotal)"></p>
                            <span class="text-xs font-semibold text-slate-500">Total</span>
                        </div>
                        <p class="text-xs font-semibold text-emerald-800">
                            <span x-text="fmt(effectivePerPerson)"></span> / person (<span x-text="currentTier?.label"></span>)
                        </p>
                    </div>

                    {{-- Tier Tabs --}}
                    <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-slate-100 p-1">
                        @foreach ($activeTiers as $tier)
                            <button
                                type="button"
                                @click="selectedTier = '{{ $tier->tier_key }}'"
                                :class="selectedTier === '{{ $tier->tier_key }}'
                                    ? 'bg-emerald-800 text-white shadow-sm'
                                    : 'text-slate-700 hover:text-slate-900'"
                                class="rounded-lg px-2 py-2 text-xs font-bold transition text-center"
                            >
                                {{ $tier->label }}
                            </button>
                        @endforeach
                    </div>

                    <div class="space-y-3.5 text-sm">
                        <div>
                            <label for="calc-start-date" class="block text-xs font-semibold text-slate-800 mb-1">Travel Start Date</label>
                            <input id="calc-start-date" type="date" x-model="startDate" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="calc-guests" class="block text-xs font-semibold text-slate-800 mb-1">Travelers ({{ $tour->min_guests }}–{{ $tour->max_guests }})</label>
                                <input id="calc-guests" type="number" x-model.number="guests" @input="syncGuests()" min="{{ $tour->min_guests }}" max="{{ $tour->max_guests }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label for="calc-rooms" class="block text-xs font-semibold text-slate-800">Rooms</label>
                                    <button type="button" x-show="roomsManual" @click="resetRooms()" class="text-[11px] font-semibold text-emerald-700 hover:underline">Twin-share</button>
                                </div>
                                <input id="calc-rooms" type="number" :value="rooms" @input="setRoomsManual($event.target.value)" min="1" max="{{ $tour->max_guests }}" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            @if ($tour->supports_flight_option)
                                <div>
                                    <label for="calc-travel-mode" class="block text-xs font-semibold text-slate-800 mb-1">Travel Mode</label>
                                    <select id="calc-travel-mode" x-model="travelMode" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                        <option value="by_road">By Road</option>
                                        <option value="by_air">By Air (Flight)</option>
                                    </select>
                                </div>
                            @endif

                            @if ($departureCities !== [])
                                <div>
                                    <label for="calc-departure-city" class="block text-xs font-semibold text-slate-800 mb-1">Departure City</label>
                                    <select id="calc-departure-city" x-model="departureCity" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                        @foreach ($departureCities as $city)
                                            <option value="{{ $city }}">{{ $city }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif

                            <div>
                                <label for="calc-currency" class="block text-xs font-semibold text-slate-800 mb-1">Currency</label>
                                <select id="calc-currency" x-model="currency" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                    <option value="PKR">PKR</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                        </div>

                        {{-- Live Breakdown --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2 text-xs">
                            <div class="flex items-center justify-between text-slate-700">
                                <span><span x-text="currentTier?.label"></span> (<span x-text="guests"></span> &times; <span x-text="fmt(unitPrice)"></span>)</span>
                                <span class="font-semibold text-slate-900" x-text="fmt(baseTotal)"></span>
                            </div>
                            <div class="flex items-center justify-between text-slate-700" x-show="extraRooms > 0 && extraRoomUnit > 0">
                                <span>Extra Rooms (<span x-text="extraRooms"></span> above twin-share)</span>
                                <span class="font-semibold text-slate-900" x-text="fmt(extraRoomTotal)"></span>
                            </div>
                            <div class="flex items-center justify-between text-slate-700" x-show="travelMode === 'by_air' && flightUnit > 0">
                                <span>By-Air Flight Supplement (<span x-text="guests"></span> &times; <span x-text="fmt(flightUnit)"></span>)</span>
                                <span class="font-semibold text-slate-900" x-text="fmt(flightTotal)"></span>
                            </div>
                            <div class="border-t border-slate-200 pt-2 flex items-center justify-between text-sm font-extrabold text-slate-900">
                                <span>Estimated Total</span>
                                <span class="text-emerald-800" x-text="fmt(grandTotal)"></span>
                            </div>
                        </div>

                        <a :href="bookingUrl" class="inline-flex w-full items-center justify-center rounded-xl bg-emerald-800 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-900 transition">
                            Book <span class="mx-1" x-text="currentTier?.label"></span> Package
                        </a>
                    </div>
                @else
                    <div class="space-y-1">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Transparent Pricing</span>
                        <p class="text-2xl font-extrabold text-slate-900">{{ $tour->displayPrice('PKR') }}</p>
                        @if ($tour->pricing_model !== \App\Modules\Tours\Models\Tour::PRICING_CUSTOM_QUOTE && $tour->base_price_usd)
                            <p class="text-xs font-semibold text-slate-600">{{ $tour->displayPrice('USD') }}</p>
                        @endif
                    </div>

                    @if (session('booking_entry_status'))
                        <x-ui.alert type="success">{{ session('booking_entry_status') }}</x-ui.alert>
                    @endif

                    @error('booking_entry')
                        <x-ui.alert type="error">{{ $message }}</x-ui.alert>
                    @enderror

                    <form method="POST" action="{{ route('tours.booking-entry', ['slug' => $tour->slug]) }}" class="space-y-4">
                        @csrf

                        @if ($tour->openDepartures->isNotEmpty())
                            <div class="space-y-1.5">
                                <label for="departure-id" class="block text-sm font-semibold text-slate-900">Scheduled Departure (Optional)</label>
                                <select id="departure-id" name="departure_id" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                                    <option value="">Custom Private Start Date</option>
                                    @foreach ($tour->openDepartures as $dep)
                                        <option value="{{ $dep->id }}" @selected((int) old('departure_id') === $dep->id)>
                                            {{ $dep->start_date->format('d M Y') }} ({{ $dep->remainingSeats() }} seats open)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <x-ui.input
                            label="Preferred Start Date"
                            name="start_date"
                            type="date"
                            :value="now()->addDays(max(7, $tour->booking_lead_days))->toDateString()"
                            hint="Advance lead time: at least {{ $tour->booking_lead_days }} day(s)."
                        />

                        <div class="grid grid-cols-2 gap-3">
                            <x-ui.input
                                label="Travelers"
                                name="guests"
                                type="number"
                                :value="$tour->min_guests"
                                min="{{ $tour->min_guests }}"
                                max="{{ $tour->max_guests }}"
                                required
                            />

                            <div class="space-y-1.5">
                                <label for="quote-currency" class="block text-sm font-semibold text-slate-900">Currency</label>
                                <select id="quote-currency" name="currency" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900">
                                    <option value="PKR">PKR</option>
                                    <option value="USD">USD</option>
                                </select>
                            </div>
                        </div>

                        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                            Check Dates &amp; Continue
                        </x-ui.button>
                    </form>
                @endif

                <div class="border-t border-slate-100 pt-4 space-y-2 text-xs text-slate-600">
                    <p>&bull; Company fleet options include professional driver at zero extra cost.</p>
                    <p>&bull; Preferred tour hotel availability is verified externally by our booking officers before confirmation.</p>
                    <x-ui.button href="/contact" variant="outline" size="sm" class="w-full mt-2">
                        Ask a Booking Officer
                    </x-ui.button>
                </div>
            </x-ui.card>
        </aside>
    </section>
@endsection
