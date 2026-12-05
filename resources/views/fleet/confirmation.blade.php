@extends('layouts.public')

@section('title', 'Vehicle Booking Confirmed: '.$booking->booking_reference.' — Precious Pakistan')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:px-8">
        <x-ui.card class="border-t-4 border-t-amber-600 space-y-6">
            <div class="space-y-2">
                <x-ui.badge tone="emerald">Vehicle Booking Received</x-ui.badge>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-emerald-950">
                    Thank you, {{ $booking->customer_name }}!
                </h1>
                <p class="text-sm text-slate-600">
                    Your company-driver vehicle booking request has been logged under reference
                    <strong class="text-amber-700">{{ $booking->booking_reference }}</strong>.
                </p>
            </div>

            <dl class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-slate-50/70 px-5 text-sm">
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600">Booking Reference</dt>
                    <dd class="font-extrabold text-emerald-950">{{ $booking->booking_reference }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600">Vehicle</dt>
                    <dd class="font-bold text-emerald-950">{{ $booking->vehicle?->name }} ({{ $booking->vehicle?->drivetrainLabel() }} &bull; {{ ucfirst((string) $booking->vehicle?->transmission) }})</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600">Rental Dates</dt>
                    <dd class="font-semibold text-slate-900">{{ $booking->pickup_date?->format('d M Y') }} &rarr; {{ $booking->dropoff_date?->format('d M Y') }} ({{ $booking->days_count }} {{ \Illuminate\Support\Str::plural('Day', $booking->days_count) }})</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600">Pickup City</dt>
                    <dd class="font-semibold text-slate-900">{{ $booking->pickup_city }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600">Fuel Option</dt>
                    <dd class="font-semibold text-slate-900">{{ \App\Modules\Fleet\Models\VehicleBooking::FUEL_MODES[$booking->fuel_mode] ?? $booking->fuel_mode }}</dd>
                </div>
                <div class="py-3 flex justify-between gap-4">
                    <dt class="text-slate-600">Estimated Total</dt>
                    <dd class="font-extrabold text-amber-700">
                        @if ($booking->currency === 'USD' && $booking->estimated_total_usd)
                            USD {{ number_format((float) $booking->estimated_total_usd, 2) }}
                        @elseif ($booking->estimated_total_pkr)
                            PKR {{ number_format((float) $booking->estimated_total_pkr, 0) }}
                        @else
                            Custom Quote (Team Reviewing)
                        @endif
                    </dd>
                </div>
            </dl>

            <div class="flex flex-wrap gap-3 pt-2">
                <x-ui.button href="{{ route('fleet.index') }}" variant="primary">Browse More Vehicles</x-ui.button>
                <x-ui.button href="{{ route('home') }}" variant="outline">Back to Home</x-ui.button>
            </div>
        </x-ui.card>
    </section>
@endsection
