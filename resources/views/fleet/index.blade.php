@extends('layouts.public')

@section('title', 'Company Fleet & Driver-Included Vehicles — Precious Pakistan')
@section('meta_description', 'Browse and book Precious Pakistan company-managed 4x4 SUVs, vans, sedans, and coasters with drivers always included and transparent seasonal with-fuel or without-fuel rates.')

@push('head_meta')
    <link rel="canonical" href="{{ route('fleet.index') }}">
@endpush

@section('content')
    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <x-ui.badge tone="dark">Driver Always Included — Zero Extra Driver Fee</x-ui.badge>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                Company-Managed Pakistan Fleet &amp; Car Rentals
            </h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                Book any Precious Pakistan vehicle directly for your itinerary or mountain transfer. Every rate includes a professional company driver; choose transparently between <strong>with-fuel</strong> and <strong>without-fuel</strong> seasonal daily pricing.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 space-y-8">
        {{-- Filter Bar --}}
        <x-ui.card>
            <form method="GET" action="{{ route('fleet.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 items-end">
                <div class="lg:col-span-3 space-y-1">
                    <label for="fleet-passengers" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Passengers</label>
                    <select id="fleet-passengers" name="passengers" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">Any Capacity</option>
                        @foreach ([2, 4, 6, 8, 12, 20] as $cap)
                            <option value="{{ $cap }}" @selected(($filters['passengers'] ?? null) === $cap)>{{ $cap }}+ Persons</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3 space-y-1">
                    <label for="fleet-transmission" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Transmission</label>
                    <select id="fleet-transmission" name="transmission" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">Auto &amp; Manual</option>
                        <option value="automatic" @selected(($filters['transmission'] ?? null) === 'automatic')>Automatic</option>
                        <option value="manual" @selected(($filters['transmission'] ?? null) === 'manual')>Manual</option>
                    </select>
                </div>

                <div class="lg:col-span-3 space-y-1">
                    <label for="fleet-drivetrain" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Drive / 4x4</label>
                    <select id="fleet-drivetrain" name="drivetrain" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">All Drivetrains</option>
                        @foreach (\App\Modules\Fleet\Models\Vehicle::DRIVETRAINS as $dKey => $dLabel)
                            <option value="{{ $dKey }}" @selected(($filters['drivetrain'] ?? null) === $dKey)>{{ $dLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3 flex gap-2">
                    <x-ui.button type="submit" variant="accent" size="sm" class="flex-1">Filter Vehicles</x-ui.button>
                    <x-ui.button href="{{ route('fleet.index') }}" variant="outline" size="sm">Reset</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Vehicle Grid --}}
        @if ($vehicles->isEmpty())
            <x-ui.card class="text-center py-12 space-y-3">
                <h2 class="text-lg font-bold text-emerald-950">No vehicles matched your filters</h2>
                <p class="text-sm text-slate-600">Reset filters or contact our fleet desk for a custom multi-vehicle arrangement.</p>
                <div class="pt-2 flex justify-center gap-3">
                    <x-ui.button href="{{ route('fleet.index') }}" variant="outline" size="sm">Reset Filters</x-ui.button>
                    <x-ui.button href="/contact" variant="accent" size="sm">Contact Fleet Desk</x-ui.button>
                </div>
            </x-ui.card>
        @else
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                @foreach ($vehicles as $vehicle)
                    @php
                        $firstRate = $vehicle->seasonalRates->first();
                        $bookHref = route('fleet.book', array_filter([
                            'slug' => $vehicle->slug,
                            'start_date' => $filters['start_date'] ?? null,
                            'fuel_mode' => $filters['fuel_mode'] ?? null,
                            'passengers' => $filters['passengers'] ?? null,
                        ]));
                    @endphp
                    <div class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <div class="aspect-[4/3] sm:aspect-[16/9] w-full overflow-hidden bg-emerald-950 relative">
                                <x-ui.responsive-picture
                                    :desktop="$vehicle->hero_image_url"
                                    :mobile="$vehicle->hero_image_mobile_url"
                                    :alt="$vehicle->name"
                                    fallback-desktop="/images/samples/desktop/car-prado.svg"
                                    fallback-mobile="/images/samples/mobile/car-prado.svg"
                                    img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                />
                                <span class="absolute top-3 left-3 rounded-full bg-amber-600 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white shadow-xs">
                                    Driver Included
                                </span>
                                @if ($vehicle->model_year)
                                    <span class="absolute top-3 right-3 rounded-full bg-emerald-950/85 border border-amber-400/35 px-2.5 py-0.5 text-[11px] font-bold text-amber-200">
                                        {{ $vehicle->model_year }}
                                    </span>
                                @endif
                            </div>

                            <div class="p-6 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-ui.badge tone="emerald">{{ \App\Modules\Fleet\Models\Vehicle::TYPES[$vehicle->vehicle_type] ?? ucfirst($vehicle->vehicle_type) }}</x-ui.badge>
                                    @if ($vehicle->is_sample_content)
                                        <x-ui.badge tone="demo">Sample Fleet</x-ui.badge>
                                    @endif
                                </div>

                                <div>
                                    <h2 class="text-xl font-bold text-emerald-950">{{ $vehicle->name }}</h2>
                                    @if (filled($vehicle->make) || filled($vehicle->model))
                                        <p class="text-xs font-medium text-slate-500 mt-0.5">{{ trim($vehicle->make.' '.$vehicle->model) }}</p>
                                    @endif
                                </div>

                                {{-- Structured Specs Badges (Auto/Manual, Persons, 4x4/Drivetrain, Fuel, Bags, A/C) --}}
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs">
                                    <div class="flex items-center gap-2 rounded-lg border border-emerald-900/10 bg-emerald-50/60 px-2.5 py-2 text-emerald-950 font-semibold">
                                        <span class="text-amber-600 font-bold" aria-hidden="true">&#9679;</span>
                                        <span>{{ $vehicle->passenger_capacity }} Persons</span>
                                    </div>
                                    <div class="flex items-center gap-2 rounded-lg border border-emerald-900/10 bg-emerald-50/60 px-2.5 py-2 text-emerald-950 font-semibold">
                                        <span class="text-amber-600 font-bold" aria-hidden="true">&#9679;</span>
                                        <span>{{ ucfirst((string) $vehicle->transmission) }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 rounded-lg border border-amber-600/25 bg-amber-50/70 px-2.5 py-2 text-amber-950 font-bold">
                                        <span class="text-amber-600 font-bold" aria-hidden="true">&#9679;</span>
                                        <span>{{ $vehicle->drivetrainLabel() }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-slate-800 font-semibold">
                                        <span class="text-emerald-700 font-bold" aria-hidden="true">&#9679;</span>
                                        <span>{{ $vehicle->fuelTypeLabel() }}</span>
                                    </div>
                                    <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-slate-800 font-semibold">
                                        <span class="text-emerald-700 font-bold" aria-hidden="true">&#9679;</span>
                                        <span>{{ $vehicle->luggage_capacity }} Bags</span>
                                    </div>
                                    <div class="flex items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-slate-800 font-semibold">
                                        <span class="text-emerald-700 font-bold" aria-hidden="true">&#9679;</span>
                                        <span>{{ $vehicle->has_ac ? 'A/C Equipped' : 'Non-A/C' }}</span>
                                    </div>
                                </div>

                                @if ($vehicle->summary)
                                    <p class="text-sm leading-relaxed text-slate-600">{{ $vehicle->summary }}</p>
                                @endif

                                @if ($firstRate)
                                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-emerald-900/10 bg-emerald-50/40 p-3.5 text-xs">
                                        <div>
                                            <span class="block uppercase tracking-wider text-slate-500">With Fuel / Day</span>
                                            <span class="mt-0.5 block text-sm font-extrabold text-emerald-950">
                                                {{ $firstRate->with_fuel_rate_pkr ? 'PKR '.number_format((float) $firstRate->with_fuel_rate_pkr, 0) : 'Request Quote' }}
                                            </span>
                                        </div>
                                        <div>
                                            <span class="block uppercase tracking-wider text-slate-500">Without Fuel / Day</span>
                                            <span class="mt-0.5 block text-sm font-extrabold text-emerald-950">
                                                {{ $firstRate->without_fuel_rate_pkr ? 'PKR '.number_format((float) $firstRate->without_fuel_rate_pkr, 0) : 'Request Quote' }}
                                            </span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="px-6 pb-6 pt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 text-xs">
                            <span class="text-slate-600">
                                Routes: {{ collect($vehicle->routing_suitability ?? [])->map(fn ($r) => \App\Modules\Fleet\Models\Vehicle::ROUTE_TAGS[$r] ?? $r)->take(2)->join(', ') }}
                            </span>
                            <x-ui.button href="{{ $bookHref }}" variant="accent" size="sm">Book Now</x-ui.button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
