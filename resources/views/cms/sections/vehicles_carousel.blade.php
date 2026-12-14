@php
    $liveVehicles = \Illuminate\Support\Facades\Schema::hasTable('vehicles')
        ? \App\Modules\Fleet\Models\Vehicle::query()
            ->where('status', \App\Modules\Fleet\Models\Vehicle::STATUS_ACTIVE)
            ->with(['seasonalRates' => fn ($q) => $q->where('is_active', true)->orderBy('valid_from')])
            ->orderBy('passenger_capacity')
            ->limit(10)
            ->get()
        : collect();
@endphp

<section id="fleet" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.section-heading
                :eyebrow="$config['eyebrow'] ?? 'Company-Managed Fleet'"
                :title="$config['heading'] ?? 'Tour Vehicles with Included Drivers'"
                :subtitle="$config['subtitle'] ?? null"
                :icon="$config['icon'] ?? null"
                :icon-url="$config['icon_image_url'] ?? null"
                :dark="$isDarkStyle"
            />
            <div class="flex items-center gap-3">
                <x-ui.badge tone="amber">Driver Always Included</x-ui.badge>
                <a href="{{ route('fleet.index') }}" class="text-sm font-bold text-amber-600 hover:text-amber-700 whitespace-nowrap">View Full Fleet &rarr;</a>
            </div>
        </div>

        @if (filled($config['driver_note'] ?? null))
            <p class="mt-4 text-sm font-medium text-emerald-900 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3">
                {{ $config['driver_note'] }}
            </p>
        @endif

        @if ($liveVehicles->isNotEmpty())
            <x-ui.horizontal-slider label="Cars Available" :interval="4000">
                @foreach ($liveVehicles as $vehicle)
                    @php $rate = $vehicle->seasonalRates->first(); @endphp
                    <div class="w-[84%] sm:w-[46%] lg:w-[23.5%] shrink-0 snap-start group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <div class="aspect-[4/3] w-full overflow-hidden bg-emerald-950 relative">
                                <x-ui.responsive-picture
                                    :desktop="$vehicle->hero_image_url"
                                    :mobile="$vehicle->hero_image_mobile_url"
                                    :alt="$vehicle->name"
                                    fallback-desktop="/images/samples/desktop/car-prado.svg"
                                    fallback-mobile="/images/samples/mobile/car-prado.svg"
                                    img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                />
                                <span class="absolute top-3 left-3 rounded-full bg-amber-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">Driver Included</span>
                            </div>
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between gap-2 text-xs text-slate-600">
                                    <span class="font-bold text-amber-600">{{ \App\Modules\Fleet\Models\Vehicle::TYPES[$vehicle->vehicle_type] ?? $vehicle->vehicle_type }}</span>
                                    <span class="font-semibold">{{ $vehicle->passenger_capacity }} Persons</span>
                                </div>
                                <h3 class="text-base font-bold text-emerald-950">{{ $vehicle->name }}</h3>
                                <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                                    <span class="rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-emerald-900">{{ ucfirst((string) $vehicle->transmission) }}</span>
                                    <span class="rounded-md bg-amber-50 border border-amber-300 px-2 py-0.5 text-amber-900">{{ $vehicle->drivetrainLabel() }}</span>
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-slate-700">{{ $vehicle->has_ac ? 'A/C' : 'Standard' }}</span>
                                </div>
                                <p class="text-xs text-slate-600 line-clamp-2">{{ $vehicle->summary }}</p>
                            </div>
                        </div>
                        <div class="px-4 pb-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="font-extrabold text-emerald-950">
                                {{ $rate?->with_fuel_rate_pkr ? 'PKR '.number_format((float) $rate->with_fuel_rate_pkr, 0).'/day' : 'Seasonal Rate' }}
                            </span>
                            <a href="{{ $vehicle->bookUrl() }}" class="rounded-lg bg-amber-600 hover:bg-amber-700 px-3 py-1.5 font-bold text-white transition">Book Now</a>
                        </div>
                    </div>
                @endforeach
            </x-ui.horizontal-slider>
        @else
            <x-ui.horizontal-slider label="Cars Available" :interval="4000">
                @foreach (array_slice($config['items'] ?? [], 0, 10) as $vehicle)
                    <x-ui.card class="w-[84%] sm:w-[46%] lg:w-[23.5%] shrink-0 snap-start space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <x-ui.badge tone="{{ ($vehicle['is_sample'] ?? true) ? 'demo' : 'emerald' }}">
                                {{ ($vehicle['is_sample'] ?? true) ? 'Sample Fleet' : ($vehicle['category'] ?? 'Fleet') }}
                            </x-ui.badge>
                            <span class="text-xs font-semibold text-slate-600">{{ $vehicle['seats'] ?? '' }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900">{{ $vehicle['name'] ?? '' }}</h3>
                        <p class="text-xs font-semibold text-emerald-800">Driver: INCLUDED &bull; {{ $vehicle['fuel_note'] ?? '' }}</p>
                        <p class="text-sm text-slate-600">{{ $vehicle['summary'] ?? '' }}</p>
                    </x-ui.card>
                @endforeach
            </x-ui.horizontal-slider>
        @endif
    </div>
</section>
