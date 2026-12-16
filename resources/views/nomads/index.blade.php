@extends('layouts.public')

@section('title', 'Digital Nomad Tour Add-Ons — Precious Pakistan')
@section('meta_description', 'Attach coworking desks, meeting rooms, and transparently disclosed backup-power workspaces to eligible Precious Pakistan tours.')

@push('head_meta')
    <link rel="canonical" href="{{ route('nomads.index') }}">
@endpush

@section('content')
    <section class="pp-hero-pattern text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <x-ui.badge tone="amber">Tour Add-On Only &mdash; Standalone Workspace Checkout Disabled</x-ui.badge>
            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                Digital Nomad Workspaces in Pakistan
            </h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/90 sm:text-base">
                Combine guided northern expeditions with reserved coworking desks, private offices, or meeting rooms — always with honest power-backup and ISP disclosures.
            </p>
        </div>
    </section>

    @include('cms.partials.catalog.nomads_catalog', [
        'locations' => $locations,
        'nomadTours' => $nomadTours,
    ])
@endsection
