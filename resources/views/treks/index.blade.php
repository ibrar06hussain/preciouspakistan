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

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 space-y-8">
        {{-- Trek Grade Pills --}}
        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('treks.index') }}"
                class="rounded-full border px-4 py-1.5 text-xs font-bold transition {{ empty($filters['trek_grade']) ? 'border-amber-600 bg-amber-600 text-white' : 'border-slate-300 bg-white text-slate-800 hover:border-amber-600' }}"
            >
                All Treks
            </a>
            @foreach (\App\Modules\Tours\Models\Tour::TREK_GRADES as $gradeKey => $gradeLabel)
                <a
                    href="{{ route('treks.index', array_filter(['grade' => $gradeKey, 'region' => $filters['region'] ?? null])) }}"
                    class="rounded-full border px-4 py-1.5 text-xs font-bold transition {{ ($filters['trek_grade'] ?? null) === $gradeKey ? 'border-amber-600 bg-amber-600 text-white' : 'border-slate-300 bg-white text-slate-800 hover:border-amber-600' }}"
                >
                    {{ $gradeLabel }}
                </a>
            @endforeach
        </div>

        {{-- Filter Bar --}}
        <x-ui.card>
            <form method="GET" action="{{ route('treks.index') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-12 items-end">
                <div class="lg:col-span-4 space-y-1">
                    <label for="trek-q" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Search Treks</label>
                    <input id="trek-q" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="K2, Rakaposhi, Patundas, Fairy Meadows..." class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900">
                </div>

                <div class="lg:col-span-3 space-y-1">
                    <label for="trek-grade" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Trek Grade</label>
                    <select id="trek-grade" name="grade" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">All Trek Grades</option>
                        @foreach (\App\Modules\Tours\Models\Tour::TREK_GRADES as $k => $v)
                            <option value="{{ $k }}" @selected(($filters['trek_grade'] ?? null) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3 space-y-1">
                    <label for="trek-region" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Region</label>
                    <select id="trek-region" name="region" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        <option value="">All Regions</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region->slug }}" @selected(($filters['region'] ?? null) === $region->slug)>{{ $region->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-2 flex gap-2">
                    <x-ui.button type="submit" variant="accent" size="sm" class="flex-1">Filter</x-ui.button>
                    <x-ui.button href="{{ route('treks.index') }}" variant="outline" size="sm">Reset</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        {{-- Treks Grid --}}
        @if ($treks->isEmpty())
            <x-ui.card class="text-center py-12 space-y-3">
                <h2 class="text-lg font-bold text-emerald-950">No treks matched your filter</h2>
                <p class="text-sm text-slate-600">Try resetting the trek grade or region filter, or contact us for a custom expedition itinerary.</p>
                <div class="pt-2 flex justify-center gap-3">
                    <x-ui.button href="{{ route('treks.index') }}" variant="outline" size="sm">Reset Filters</x-ui.button>
                    <x-ui.button href="/contact" variant="accent" size="sm">Request Custom Trek</x-ui.button>
                </div>
            </x-ui.card>
        @else
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($treks as $trek)
                    <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between">
                        <div>
                            <a href="{{ $trek->publicUrl() }}" class="block aspect-[16/10] w-full overflow-hidden bg-emerald-950 relative">
                                <x-ui.responsive-picture
                                    :desktop="$trek->hero_image_url"
                                    :mobile="$trek->hero_image_mobile_url"
                                    :alt="$trek->title"
                                    fallback-desktop="/images/samples/desktop/tour-hunza.svg"
                                    fallback-mobile="/images/samples/mobile/tour-hunza.svg"
                                    img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                />
                                <span class="absolute top-3 left-3 rounded-full bg-emerald-950/85 border border-amber-400/35 px-2.5 py-0.5 text-[11px] font-bold text-amber-200">
                                    {{ $trek->duration_days }} Days / {{ $trek->duration_nights }} Nights
                                </span>
                                <span class="absolute bottom-3 left-3 rounded-full bg-amber-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                    {{ $trek->trekGradeLabel() }}
                                </span>
                            </a>

                            <div class="p-5 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs text-slate-600">
                                    <span class="font-bold uppercase tracking-wider text-emerald-800">
                                        {{ $trek->destinations->first()?->region?->name ?: 'Gilgit-Baltistan' }}
                                    </span>
                                    @if (filled($trek->max_altitude))
                                        <span>&bull;</span>
                                        <span class="font-semibold text-amber-700">Max {{ $trek->max_altitude }}</span>
                                    @endif
                                </div>

                                <h2 class="text-lg font-bold text-emerald-950 leading-snug group-hover:text-emerald-800 transition">
                                    <a href="{{ $trek->publicUrl() }}">{{ $trek->title }}</a>
                                </h2>

                                <p class="text-sm leading-relaxed text-slate-600 line-clamp-3">{{ $trek->summary }}</p>
                            </div>
                        </div>

                        <div class="px-5 pb-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                            <div>
                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Expedition Rate</span>
                                <span class="text-sm font-extrabold text-emerald-950">{{ $trek->displayPrice('USD') }}</span>
                            </div>
                            <x-ui.button href="{{ $trek->publicUrl() }}" variant="primary" size="sm">
                                Trek Details &rarr;
                            </x-ui.button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
