@extends('layouts.public')

@section('title', 'Explore Pakistan Destinations — Precious Pakistan')
@section('meta_description', 'Browse destinations across Gilgit-Baltistan, Azad Jammu & Kashmir, Khyber Pakhtunkhwa, Punjab, Sindh, Balochistan, and Islamabad Capital Territory.')

@push('head_meta')
    <link rel="canonical" href="{{ route('destinations.index') }}">
@endpush

@section('content')
    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-5">
            <x-ui.badge tone="dark">All-Pakistan Geographic Explorer</x-ui.badge>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                Destinations Across Every Region of Pakistan
            </h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                Filter curated destinations across Punjab, Sindh, Khyber Pakhtunkhwa, Balochistan, Gilgit-Baltistan, Azad Jammu &amp; Kashmir, and Islamabad Capital Territory.
            </p>
        </div>
    </section>

    @include('cms.partials.catalog.destinations_catalog', [
        'regions' => $regions,
        'districts' => $districts,
        'destinations' => $destinations,
        'selectedRegionSlug' => $selectedRegionSlug,
        'selectedDistrictSlug' => $selectedDistrictSlug,
        'searchQuery' => $searchQuery,
        'geoJson' => $geoJson,
    ])
@endsection
