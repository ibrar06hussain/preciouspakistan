@extends('layouts.public')

@section('title', $trek->seo_title ?: $trek->title.' — Precious Pakistan Treks')
@section('meta_description', $trek->seo_description ?: $trek->summary)

@push('head_meta')
    <link rel="canonical" href="{{ $trek->canonical_url ?: $trek->publicUrl() }}">
    @if ($trek->noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
@endpush

@section('content')
    @php
        $site = $siteSettings ?? [];
        $inquiryHref = '/contact?subject='.urlencode('Trek Inquiry: '.$trek->title);
        $whatsappRaw = preg_replace('/[^0-9]/', '', (string) ($site['whatsapp_number'] ?? '923345699957')) ?: '923345699957';
        $whatsappHref = 'https://wa.me/'.$whatsappRaw.'?text='.urlencode('Assalam-o-Alaikum Precious Pakistan, I would like a custom quote for the '.$trek->title.' ('.$trek->duration_days.' Days).');
    @endphp

    {{-- Full-Bleed Trek Hero --}}
    <section class="relative overflow-hidden bg-emerald-950 text-white">
        <div class="absolute inset-0 z-0 opacity-45" aria-hidden="true">
            <x-ui.responsive-picture
                :desktop="$trek->hero_image_url"
                :mobile="$trek->hero_image_mobile_url"
                :alt="$trek->title"
                fallback-desktop="/images/samples/desktop/tour-hunza.svg"
                fallback-mobile="/images/samples/mobile/tour-hunza.svg"
                :eager="true"
            />
        </div>
        <div class="absolute inset-0 z-0 bg-gradient-to-t from-emerald-950 via-emerald-950/65 to-emerald-950/60" aria-hidden="true"></div>

        <div class="relative z-10 mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 space-y-4">
            <nav aria-label="Breadcrumb" class="text-xs font-medium text-emerald-200 flex flex-wrap items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('treks.index') }}" class="hover:text-white">Treks</a>
                <span aria-hidden="true">/</span>
                <span class="text-white">{{ $trek->title }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge tone="dark">{{ $trek->trekGradeLabel() }}</x-ui.badge>
                <x-ui.badge tone="dark">{{ $trek->code }}</x-ui.badge>
                @if (filled($trek->max_altitude))
                    <x-ui.badge tone="amber">Max Altitude: {{ $trek->max_altitude }}</x-ui.badge>
                @endif
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl">
                {{ $trek->title }}
            </h1>
            <p class="max-w-3xl text-sm leading-relaxed text-emerald-50/95 sm:text-base">
                {{ $trek->summary }}
            </p>

            <dl class="grid grid-cols-2 gap-4 pt-4 border-t border-white/15 sm:grid-cols-4 max-w-3xl">
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-amber-300">Duration</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $trek->duration_days }} Days / {{ $trek->duration_nights }} Nights</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-amber-300">Trek Grade</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $trek->trekGradeLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-amber-300">Best Season</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $trek->best_season ?: 'May – October' }}</dd>
                </div>
                <div>
                    <dt class="text-[11px] uppercase tracking-wider text-amber-300">Group Size</dt>
                    <dd class="mt-0.5 text-sm font-bold text-white">{{ $trek->min_guests }}–{{ $trek->max_guests }} Trekkers</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- Main Body + Trek Quick Facts Sidebar (NO Price Calculator, NO Package Tiers) --}}
    <section
        class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 grid grid-cols-1 gap-8 lg:grid-cols-12 items-start"
        x-data="{
            openDays: [1],
            allDays: @js($trek->itineraryDays->pluck('day_number')->values()->all()),
            toggleDay(d) {
                this.openDays = this.openDays.includes(d)
                    ? this.openDays.filter(x => x !== d)
                    : [...this.openDays, d];
            },
            expandAll() { this.openDays = [...this.allDays]; },
            collapseAll() { this.openDays = []; }
        }"
    >
        <div class="lg:col-span-8 space-y-8">
            {{-- Trek Overview & Highlights --}}
            <x-ui.card class="space-y-5">
                <h2 class="text-2xl font-bold text-emerald-950">Trek Overview</h2>
                <div class="space-y-3 text-sm leading-relaxed text-slate-700 [&_h3]:text-base [&_h3]:font-bold [&_ul]:list-disc [&_ul]:pl-5">
                    {!! $trek->description_html !!}
                </div>

                @if (! empty($trek->highlights))
                    <div class="border-t border-slate-100 pt-4 space-y-2">
                        <h3 class="text-sm font-bold uppercase tracking-wider text-amber-600">Trail Highlights</h3>
                        <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2 text-sm text-slate-700">
                            @foreach ($trek->highlights as $highlight)
                                <li class="flex items-start gap-2">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-amber-600" aria-hidden="true"></span>
                                    <span>{{ $highlight }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-ui.card>

            {{-- Day-by-Day Trail Itinerary --}}
            @if ($trek->itineraryDays->isNotEmpty())
                <x-ui.card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Expedition Schedule</p>
                            <h2 class="text-xl font-bold text-emerald-950">Day-by-Day Trail Itinerary</h2>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-semibold">
                            <button type="button" @click="expandAll()" class="text-emerald-800 hover:text-amber-600 cursor-pointer">Expand All</button>
                            <span class="text-slate-300">|</span>
                            <button type="button" @click="collapseAll()" class="text-slate-600 hover:text-slate-900 cursor-pointer">Collapse All</button>
                        </div>
                    </div>

                    <div class="divide-y divide-slate-200 border border-slate-200 rounded-xl overflow-hidden">
                        @foreach ($trek->itineraryDays as $day)
                            <div class="bg-white">
                                <button
                                    type="button"
                                    @click="toggleDay({{ $day->day_number }})"
                                    class="w-full flex items-center justify-between gap-3 px-4 py-3.5 text-left hover:bg-emerald-50/50 transition cursor-pointer"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="shrink-0 rounded-lg bg-emerald-800 px-2.5 py-1 text-xs font-bold text-white">
                                            Day {{ $day->day_number }}
                                        </span>
                                        <span class="text-sm font-bold text-emerald-950 truncate">{{ $day->title }}</span>
                                    </div>
                                    <span class="text-amber-600 font-bold text-lg leading-none" x-text="openDays.includes({{ $day->day_number }}) ? '−' : '+'">+</span>
                                </button>

                                <div x-show="openDays.includes({{ $day->day_number }})" x-cloak class="px-4 pb-4 pt-1 text-sm text-slate-700 space-y-2 border-t border-slate-100">
                                    @if (filled($day->summary))
                                        <p class="leading-relaxed">{{ $day->summary }}</p>
                                    @endif
                                    <div class="flex flex-wrap gap-3 text-xs text-slate-600 pt-1">
                                        @if ($day->destination)
                                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 font-semibold text-emerald-900">
                                                Location: {{ $day->destination->name }}
                                            </span>
                                        @endif
                                        @if (filled($day->meals))
                                            <span class="rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 font-semibold text-amber-900">
                                                Meals: {{ $day->meals }}
                                            </span>
                                        @endif
                                        @if (filled($day->elevation_notes))
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-800">
                                                Altitude: {{ $day->elevation_notes }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            {{-- Inclusions & Exclusions --}}
            @if (! empty($trek->inclusions) || ! empty($trek->exclusions))
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    @if (! empty($trek->inclusions))
                        <x-ui.card class="space-y-3">
                            <h3 class="text-base font-bold text-emerald-900">What’s Included</h3>
                            <ul class="space-y-2 text-sm text-slate-700">
                                @foreach ($trek->inclusions as $inc)
                                    <li class="flex items-start gap-2">
                                        <span class="text-emerald-700 font-bold" aria-hidden="true">&#10003;</span>
                                        <span>{{ $inc }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </x-ui.card>
                    @endif

                    @if (! empty($trek->exclusions))
                        <x-ui.card class="space-y-3">
                            <h3 class="text-base font-bold text-amber-800">Not Included</h3>
                            <ul class="space-y-2 text-sm text-slate-700">
                                @foreach ($trek->exclusions as $exc)
                                    <li class="flex items-start gap-2">
                                        <span class="text-amber-600 font-bold" aria-hidden="true">&times;</span>
                                        <span>{{ $exc }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </x-ui.card>
                    @endif
                </div>
            @endif

            {{-- Trek FAQs --}}
            @if (! empty($trek->faqs))
                <x-ui.card class="space-y-4">
                    <h2 class="text-xl font-bold text-emerald-950">Trek Frequently Asked Questions</h2>
                    <div class="space-y-3">
                        @foreach ($trek->faqs as $faq)
                            <div class="rounded-xl border border-slate-200 p-4 space-y-1">
                                <h3 class="text-sm font-bold text-emerald-950">{{ $faq['question'] ?? '' }}</h3>
                                <p class="text-sm text-slate-600 leading-relaxed">{{ $faq['answer'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif
        </div>

        {{-- Right Sidebar: Trek Quick Facts + Custom Trek Quote CTA (No Calculator / No Tiers) --}}
        <aside class="lg:col-span-4 lg:sticky lg:top-24 space-y-6">
            <x-ui.card class="border-t-4 border-t-amber-600 space-y-5">
                <div class="space-y-1">
                    <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Trek Quick Facts</p>
                    <p class="text-2xl font-extrabold text-emerald-950">{{ $trek->displayPrice('USD') }}</p>
                    <p class="text-xs text-slate-500">Custom group &amp; private expedition quotes available in USD &amp; PKR.</p>
                </div>

                <dl class="divide-y divide-slate-100 text-sm">
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Trek Grade</dt>
                        <dd class="font-bold text-emerald-950">{{ $trek->trekGradeLabel() }}</dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Duration</dt>
                        <dd class="font-bold text-emerald-950">{{ $trek->duration_days }} Days / {{ $trek->duration_nights }} Nights</dd>
                    </div>
                    @if (filled($trek->max_altitude))
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <dt class="text-slate-600">Max Altitude</dt>
                            <dd class="font-bold text-amber-700">{{ $trek->max_altitude }}</dd>
                        </div>
                    @endif
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Best Season</dt>
                        <dd class="font-bold text-emerald-950">{{ $trek->best_season ?: 'May – October' }}</dd>
                    </div>
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <dt class="text-slate-600">Group Size</dt>
                        <dd class="font-bold text-emerald-950">{{ $trek->min_guests }}–{{ $trek->max_guests }} Trekkers</dd>
                    </div>
                    @if (filled($trek->pickup_location))
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <dt class="text-slate-600">Start / Pickup</dt>
                            <dd class="font-bold text-emerald-950 text-right">{{ $trek->pickup_location }}</dd>
                        </div>
                    @endif
                </dl>

                <div class="space-y-2.5 pt-1">
                    <x-ui.button href="{{ $inquiryHref }}" variant="accent" size="lg" class="w-full">
                        Inquire / Request Custom Trek Quote
                    </x-ui.button>
                    <x-ui.button href="{{ $whatsappHref }}" target="_blank" rel="noopener noreferrer" variant="primary" size="md" class="w-full">
                        Chat on WhatsApp
                    </x-ui.button>
                </div>

                <p class="text-[11px] leading-relaxed text-slate-500 text-center">
                    Licensed local mountain guides, permits, porters &amp; full camp logistics tailored to your dates.
                </p>
            </x-ui.card>
        </aside>
    </section>
@endsection
