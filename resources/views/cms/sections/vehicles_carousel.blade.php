@php
    $liveVehicles = \Illuminate\Support\Facades\Schema::hasTable('vehicles')
        ? \App\Modules\Fleet\Models\Vehicle::query()
            ->where('status', \App\Modules\Fleet\Models\Vehicle::STATUS_ACTIVE)
            ->with(['seasonalRates' => fn ($q) => $q->where('is_active', true)->orderBy('valid_from')])
            ->orderBy('passenger_capacity')
            ->limit(6)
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
            />
            <div class="flex items-center gap-3">
                <x-ui.badge tone="emerald">Driver Always Included</x-ui.badge>
                <a href="{{ route('fleet.index') }}" class="text-sm font-bold text-emerald-800 hover:underline whitespace-nowrap">View Full Fleet &rarr;</a>
            </div>
        </div>

        @if (filled($config['driver_note'] ?? null))
            <p class="mt-4 text-sm font-medium text-emerald-900 bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-3">
                {{ $config['driver_note'] }}
            </p>
        @endif

        @if ($liveVehicles->isNotEmpty())
            <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                @foreach ($liveVehicles as $vehicle)
                    @php $rate = $vehicle->seasonalRates->first(); @endphp
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <div class="aspect-[4/3] sm:aspect-[16/10] w-full overflow-hidden bg-slate-900 relative">
                                <x-ui.responsive-picture
                                    :desktop="$vehicle->hero_image_url"
                                    :mobile="$vehicle->hero_image_mobile_url"
                                    :alt="$vehicle->name"
                                    fallback-desktop="/images/samples/desktop/car-prado.svg"
                                    fallback-mobile="/images/samples/mobile/car-prado.svg"
                                    img-class="w-full h-full object-cover hover:scale-105 transition duration-500"
                                />
                                <span class="absolute top-3 left-3 rounded-full bg-emerald-700/90 px-2.5 py-0.5 text-[11px] font-bold text-white">Driver Included</span>
                            </div>
                            <div class="p-5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2 text-xs text-slate-600">
                                    <span class="font-bold text-emerald-800">{{ \App\Modules\Fleet\Models\Vehicle::TYPES[$vehicle->vehicle_type] ?? $vehicle->vehicle_type }}</span>
                                    <span class="font-semibold">Up to {{ $vehicle->passenger_capacity }} Seats</span>
                                </div>
                                <h3 class="text-lg font-bold text-slate-900">{{ $vehicle->name }}</h3>
                                <p class="text-sm text-slate-600 line-clamp-2">{{ $vehicle->summary }}</p>
                            </div>
                        </div>
                        <div class="px-5 pb-5 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                            <span class="font-bold text-slate-900">
                                {{ $rate?->with_fuel_rate_pkr ? 'From PKR '.number_format((float) $rate->with_fuel_rate_pkr, 0).'/day' : 'Seasonal Rate' }}
                            </span>
                            <a href="{{ route('fleet.index') }}" class="font-bold text-emerald-800 hover:underline">Compare Fuel Plans &rarr;</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
                @foreach ($config['items'] ?? [] as $vehicle)
                    <x-ui.card class="space-y-3">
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
            </div>
        @endif
    </div>
</section>
