@extends('layouts.public')

@php
    $categoryPage = $categoryPage ?? null;
    $categorySlugMap = [];
    foreach (\App\Modules\Tours\Models\Tour::CATEGORY_LANDING_PAGES as $catSlug => $catMeta) {
        $categorySlugMap[$catMeta['category']] = url('/'.$catSlug);
    }
    $activeActionUrl = $categoryPage ? url('/'.$categoryPage['slug']) : route('tours.index');
    $canonicalHref = $categoryPage ? url('/'.$categoryPage['slug']) : route('tours.index');
@endphp

@section('title', $categoryPage['seo_title'] ?? 'Pakistan Tour Packages — Precious Pakistan')
@section('meta_description', $categoryPage['seo_description'] ?? 'Browse company-operated sightseeing, cultural, honeymoon, family, corporate, luxury, religious, and historical tours across Pakistan.')

@push('head_meta')
    <link rel="canonical" href="{{ $canonicalHref }}">
@endpush

@section('content')
    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <x-ui.badge tone="dark">{{ $categoryPage['badge'] ?? 'Company-Operated Tour Catalog' }}</x-ui.badge>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                {{ $categoryPage['heading'] ?? 'Curated Pakistan Tour Packages' }}
            </h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                {{ $categoryPage['intro'] ?? 'Private, group, scenic, cultural, honeymoon, and Digital Nomad-ready tour packages operated directly by Precious Pakistan with included-driver company fleet and verified tour hotels.' }}
                <a href="{{ route('treks.index') }}" class="font-bold text-amber-300 underline hover:text-amber-200 ml-1">Looking for Alpine Treks? &rarr;</a>
            </p>
        </div>
    </section>

    @include('cms.partials.catalog.tours_catalog', [
        'tours' => $tours,
        'regions' => $regions,
        'destinations' => $destinations,
        'filters' => $filters,
        'categoryPage' => $categoryPage,
    ])
@endsection
