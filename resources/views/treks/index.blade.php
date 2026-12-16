@extends('layouts.public')

@section('title', 'Pakistan Treks & Expeditions — Precious Pakistan')
@section('meta_description', 'Explore guided Karakoram, Himalayan, and Hindu Kush treks across Pakistan — Easy to Moderate, Moderate to Hard, and Hard to Technical expeditions.')

@push('head_meta')
    <link rel="canonical" href="{{ route('treks.index') }}">
@endpush

@section('content')
    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <x-ui.badge tone="dark">Karakoram, Himalaya &amp; Hindu Kush</x-ui.badge>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                Pakistan Treks &amp; Alpine Expeditions
            </h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                Guided mountain treks led by licensed local expedition leaders — from scenic meadow trails to iconic base camps and high-altitude glacier passes.
                <a href="{{ route('tours.index') }}" class="font-bold text-amber-300 underline hover:text-amber-200 ml-1">Looking for Sightseeing &amp; Hotel Tours? &rarr;</a>
            </p>
        </div>
    </section>

    @include('cms.partials.catalog.treks_catalog', [
        'treks' => $treks,
        'regions' => $regions,
        'filters' => $filters,
    ])
@endsection
