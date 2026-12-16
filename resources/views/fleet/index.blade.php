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

    @include('cms.partials.catalog.fleet_catalog', [
        'vehicles' => $vehicles,
        'filters' => $filters,
    ])
@endsection
