@extends('layouts.public')

@section('title', 'Pakistan Travel Blogs & Field Guides — Precious Pakistan')
@section('meta_description', 'Read travel stories, seasonal guides, trekking preparation tips, and cultural insights from Precious Pakistan expedition leaders.')

@push('head_meta')
    <link rel="canonical" href="{{ route('blogs.index') }}">
@endpush

@section('content')
    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <x-ui.badge tone="dark">Journal &amp; Travel Stories</x-ui.badge>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                Pakistan Travel Blogs &amp; Field Guides
            </h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                First-hand mountain notes, seasonal blossom and autumn calendars, trekking checklists, and road-trip routes written by Precious Pakistan tour managers.
            </p>
        </div>
    </section>

    @include('cms.partials.catalog.blogs_catalog', [
        'posts' => $posts,
        'filters' => $filters,
    ])
@endsection
