@extends('layouts.public')

@section('title', $destination->seo_title ?: $destination->name.' — '.$destination->region?->name.' — Precious Pakistan')
@section('meta_description', $destination->seo_description ?: $destination->summary)

@push('head_meta')
    <link rel="canonical" href="{{ $destination->canonical_url ?: $destination->publicUrl() }}">
    @if ($destination->noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
@endpush

@section('content')
    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <nav aria-label="Breadcrumb" class="text-xs font-medium text-emerald-200 flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('destinations.index') }}" class="hover:text-white">Destinations</a>
                @if ($destination->region)
                    <span aria-hidden="true">/</span>
                    <a href="{{ $destination->region->publicUrl() }}" class="hover:text-white">{{ $destination->region->name }}</a>
                @endif
                <span aria-hidden="true">/</span>
                <span class="text-white">{{ $destination->name }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                @if ($destination->region)
                    <x-ui.badge tone="dark">{{ $destination->region->name }}</x-ui.badge>
                @endif
                @if ($destination->district)
                    <x-ui.badge tone="dark">District: {{ $destination->district->name }}</x-ui.badge>
                @endif
                @if ($destination->is_sample_content)
                    <x-ui.badge tone="demo">Curated Sample Profile</x-ui.badge>
                @endif
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">{{ $destination->name }}</h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">{{ $destination->summary }}</p>

            <dl class="grid grid-cols-2 gap-4 pt-4 border-t border-white/15 sm:grid-cols-4 max-w-2xl">
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Best Season</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $destination->best_season ?: 'Year-round' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Elevation</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $destination->elevation_meters ? number_format($destination->elevation_meters).' m' : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Coordinates</dt>
                    <dd class="mt-0.5 text-xs font-mono text-white">
                        {{ $destination->latitude !== null ? number_format($destination->latitude, 4).'°, '.number_format($destination->longitude, 4).'°' : '—' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-emerald-200">Nearby Sights</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $nearbyAttractions->count() }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @include('cms.partials.catalog.destination_profile', [
        'destination' => $destination,
        'nearbyAttractions' => $nearbyAttractions,
        'relatedTours' => $relatedTours,
        'geoJson' => $geoJson,
    ])
@endsection
