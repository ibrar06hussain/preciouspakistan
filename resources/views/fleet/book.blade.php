@extends('layouts.public')

@section('title', 'Book '.$vehicle->name.' — Company Fleet — Precious Pakistan')
@section('meta_description', 'Book '.$vehicle->name.' with a professional company driver included. Transparent with-fuel and without-fuel daily rates across Pakistan.')

@section('content')
    @php
        $withFuelPkr = (float) ($rate?->with_fuel_rate_pkr ?? 0);
        $withoutFuelPkr = (float) ($rate?->without_fuel_rate_pkr ?? 0);
        $withFuelUsd = (float) ($rate?->with_fuel_rate_usd ?? 0);
        $withoutFuelUsd = (float) ($rate?->without_fuel_rate_usd ?? 0);
    @endphp

    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 space-y-3">
            <nav aria-label="Breadcrumb" class="text-xs font-medium text-emerald-200 flex items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('fleet.index') }}" class="hover:text-white">Company Fleet</a>
                <span aria-hidden="true">/</span>
                <span class="text-white">Book {{ $vehicle->name }}</span>
            </nav>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge tone="dark">{{ \App\Modules\Fleet\Models\Vehicle::TYPES[$vehicle->vehicle_type] ?? $vehicle->vehicle_type }}</x-ui.badge>
                <x-ui.badge tone="amber">Driver Always Included</x-ui.badge>
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl">
                Book {{ $vehicle->name }}
            </h1>
            <p class="text-sm text-emerald-100/90">
                {{ $vehicle->passenger_capacity }} Persons &bull; {{ ucfirst((string) $vehicle->transmission) }} &bull; {{ $vehicle->drivetrainLabel() }} &bull; {{ $vehicle->fuelTypeLabel() }} &bull; {{ $vehicle->has_ac ? 'A/C Equipped' : 'Standard' }}
            </p>
        </div>
    </section>

    <section
        class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 grid grid-cols-1 gap-8 lg:grid-cols-12 items-start"
        x-data="{
            pickupDate: @js(old('pickup_date', $defaults['pickup_date'])),
            dropoffDate: @js(old('dropoff_date', $defaults['dropoff_date'])),
            fuelMode: @js(old('fuel_mode', $defaults['fuel_mode'])),
            currency: @js(old('currency', 'PKR')),
            rates: {
                with_fuel: { PKR: {{ $withFuelPkr }}, USD: {{ $withFuelUsd }} },
                without_fuel: { PKR: {{ $withoutFuelPkr }}, USD: {{ $withoutFuelUsd }} }
            },
            get days() {
                if (!this.pickupDate || !this.dropoffDate) return 1;
                const d1 = new Date(this.pickupDate + 'T00:00:00');
                const d2 = new Date(this.dropoffDate + 'T00:00:00');
                const diff = Math.round((d2 - d1) / 86400000);
                return diff >= 0 ? diff + 1 : 1;
            },
            get dailyRate() {
                const mode = this.rates[this.fuelMode] || this.rates.with_fuel;
                return Number(mode[this.currency] || 0);
            },
            get estimatedTotal() {
                return this.dailyRate * this.days;
            },
            fmt(amount) {
                if (!amount || amount <= 0) return 'Request Quote';
                if (this.currency === 'USD') {
                    return 'USD ' + Number(amount).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
                }
                return 'PKR ' + Math.round(amount).toLocaleString('en-US');
            }
        }"
    >
        <div class="lg:col-span-8 space-y-6">
            {{-- Vehicle Overview & Full Specs Card --}}
            <x-ui.card class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                    <div class="sm:col-span-5 aspect-[16/10] overflow-hidden rounded-xl bg-emerald-950">
                        <x-ui.responsive-picture
                            :desktop="$vehicle->hero_image_url"
                            :mobile="$vehicle->hero_image_mobile_url"
                            :alt="$vehicle->name"
                            fallback-desktop="/images/samples/desktop/car-prado.svg"
                            fallback-mobile="/images/samples/mobile/car-prado.svg"
                            img-class="w-full h-full object-cover"
                        />
                    </div>
                    <div class="sm:col-span-7 space-y-3">
                        <h2 class="text-xl font-bold text-emerald-950">{{ $vehicle->name }}</h2>
                        @if ($vehicle->summary)
                            <p class="text-sm text-slate-600">{{ $vehicle->summary }}</p>
                        @endif
                        <div class="flex flex-wrap gap-2 text-xs">
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 font-semibold text-emerald-900">{{ $vehicle->passenger_capacity }} Persons</span>
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 font-semibold text-emerald-900">{{ ucfirst((string) $vehicle->transmission) }}</span>
                            <span class="rounded-full bg-amber-50 border border-amber-300 px-3 py-1 font-bold text-amber-900">{{ $vehicle->drivetrainLabel() }}</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-800">{{ $vehicle->fuelTypeLabel() }}</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-800">{{ $vehicle->luggage_capacity }} Bags</span>
                            <span class="rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-800">{{ $vehicle->has_ac ? 'A/C Equipped' : 'Standard' }}</span>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            {{-- Booking Form --}}
            <x-ui.card>
                <h2 class="text-xl font-bold text-emerald-950 mb-1">Rental &amp; Traveler Details</h2>
                <p class="text-xs text-slate-600 mb-6">Complete your dates, fuel plan, and contact details. Our fleet coordinator will confirm vehicle &amp; driver dispatch immediately.</p>

                @if ($errors->any())
                    <x-ui.alert type="error" class="mb-5">
                        <ul class="list-disc pl-4 space-y-1 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @endif

                <form method="POST" action="{{ route('fleet.book.store', ['slug' => $vehicle->slug]) }}" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="pickup_date" class="block text-sm font-semibold text-slate-900 mb-1">Pick-up Date <span class="text-red-600">*</span></label>
                            <input id="pickup_date" type="date" name="pickup_date" x-model="pickupDate" min="{{ now()->toDateString() }}" required class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="dropoff_date" class="block text-sm font-semibold text-slate-900 mb-1">Drop-off Date <span class="text-red-600">*</span></label>
                            <input id="dropoff_date" type="date" name="dropoff_date" x-model="dropoffDate" :min="pickupDate" required class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="fuel_mode" class="block text-sm font-semibold text-slate-900 mb-1">Fuel Option (Driver Incl.) <span class="text-red-600">*</span></label>
                            <select id="fuel_mode" name="fuel_mode" x-model="fuelMode" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                                <option value="with_fuel">With Fuel + Driver Included</option>
                                <option value="without_fuel">Without Fuel + Driver Included</option>
                            </select>
                        </div>
                        <div>
                            <label for="passengers" class="block text-sm font-semibold text-slate-900 mb-1">Passengers <span class="text-red-600">*</span></label>
                            <input id="passengers" type="number" name="passengers" min="1" max="{{ $vehicle->passenger_capacity }}" value="{{ old('passengers', $defaults['passengers']) }}" required class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                        </div>
                        <div>
                            <label for="currency" class="block text-sm font-semibold text-slate-900 mb-1">Quote Currency</label>
                            <select id="currency" name="currency" x-model="currency" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">
                                <option value="PKR">PKR</option>
                                <option value="USD">USD</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-ui.input name="pickup_city" label="Pickup City / Airport" required placeholder="Islamabad / Lahore / Skardu" :value="old('pickup_city', 'Islamabad')" />
                        <x-ui.input name="route_notes" label="Planned Route / Destinations" placeholder="e.g. Islamabad → Hunza → Skardu" :value="old('route_notes')" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <x-ui.input name="customer_name" label="Full Name" required :value="old('customer_name', auth()->user()?->name)" />
                        <x-ui.input name="customer_email" label="Email Address" type="email" required :value="old('customer_email', auth()->user()?->email)" />
                        <x-ui.input name="customer_phone" label="Phone / WhatsApp" required placeholder="+92 3XX XXXXXXX" :value="old('customer_phone')" />
                    </div>

                    <div>
                        <label for="special_requests" class="block text-sm font-semibold text-slate-900 mb-1">Special Requests (Optional)</label>
                        <textarea id="special_requests" name="special_requests" rows="3" placeholder="Child seat, roof rack, airport flight timing, etc." class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900">{{ old('special_requests') }}</textarea>
                    </div>

                    <div class="pt-2">
                        <x-ui.button type="submit" variant="accent" size="lg" class="w-full sm:w-auto">
                            Confirm Vehicle Booking Request &rarr;
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        </div>

        {{-- Right Sidebar: Live Rate Summary --}}
        <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-5">
            <x-ui.card class="border-t-4 border-t-amber-600 space-y-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Live Rental Summary</p>
                    <h2 class="text-lg font-extrabold text-emerald-950">{{ $vehicle->name }}</h2>
                </div>

                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="py-2.5 flex items-center justify-between">
                        <dt class="text-slate-600">Rental Duration</dt>
                        <dd class="font-bold text-emerald-950"><span x-text="days"></span> <span x-text="days === 1 ? 'Day' : 'Days'"></span></dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <dt class="text-slate-600">Driver Fee</dt>
                        <dd class="font-bold text-emerald-700">INCLUDED (Free)</dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <dt class="text-slate-600">Fuel Plan</dt>
                        <dd class="font-bold text-emerald-950" x-text="fuelMode === 'with_fuel' ? 'With Fuel' : 'Without Fuel'"></dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between">
                        <dt class="text-slate-600">Daily Rate</dt>
                        <dd class="font-bold text-emerald-950" x-text="fmt(dailyRate)"></dd>
                    </div>
                    <div class="py-3 flex items-center justify-between">
                        <dt class="font-bold text-slate-900">Estimated Total</dt>
                        <dd class="text-xl font-extrabold text-amber-600" x-text="fmt(estimatedTotal)"></dd>
                    </div>
                </dl>

                <p class="text-[11px] leading-relaxed text-slate-500">
                    No immediate charge required. Our fleet desk verifies vehicle availability and confirms your driver details via WhatsApp &amp; email.
                </p>
            </x-ui.card>
        </aside>
    </section>
@endsection
