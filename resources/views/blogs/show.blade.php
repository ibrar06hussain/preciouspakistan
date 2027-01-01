@extends('layouts.public')

@php
    $seoTitle = $post->seo_title ?: $post->title.' — '.($siteSettings['site_name'] ?? 'Precious Pakistan');
    $seoDescription = $post->seo_description ?: ($post->excerpt ?: 'Read '.$post->title.' on Precious Pakistan.');
    $ogImage = filled($post->og_image_url)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($post->og_image_url)
        : \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($post->hero_image_url);
    $shareUrl = urlencode($post->publicUrl());
    $shareText = urlencode($post->title);
@endphp

@section('title', $seoTitle)
@section('meta_description', $seoDescription)
@section('transparent_header', '1')

@push('head_meta')
    <link rel="canonical" href="{{ $post->publicUrl() }}">
    @if ($post->noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta property="og:title" content="{{ $seoTitle }}">
    <meta property="og:description" content="{{ $seoDescription }}">
    <meta property="og:type" content="article">
    @if (filled($ogImage))
        <meta property="og:image" content="{{ $ogImage }}">
    @endif
@endpush

@section('content')
    <section class="pp-hero-pattern text-white w-full">
        <div class="mx-auto max-w-4xl px-4 pt-28 pb-14 sm:px-6 sm:pt-36 sm:pb-16 lg:px-8 space-y-5">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-emerald-200">
                <a href="{{ route('home') }}" class="hover:text-white">Home</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('blogs.index') }}" class="hover:text-white">Blogs</a>
                <span aria-hidden="true">/</span>
                <span class="text-amber-300">{{ $post->categoryLabel() }}</span>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge tone="amber">{{ $post->categoryLabel() }}</x-ui.badge>
                @if ($post->is_featured)
                    <x-ui.badge tone="dark">Featured Story</x-ui.badge>
                @endif
            </div>

            <h1 class="text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl leading-tight">
                {{ $post->title }}
            </h1>

            @if (filled($post->excerpt))
                <p class="text-base leading-relaxed text-emerald-50/90 sm:text-lg">
                    {{ $post->excerpt }}
                </p>
            @endif

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 pt-2 text-xs font-medium text-emerald-100/85 border-t border-white/15">
                <span>By <strong class="text-white">{{ $post->displayAuthor() }}</strong></span>
                <span>&bull;</span>
                <span>{{ ($post->published_at ?? $post->created_at)?->format('F j, Y') }}</span>
                <span>&bull;</span>
                <span>{{ $post->read_time_minutes }} min read</span>
            </div>
        </div>
    </section>

    <article class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8 space-y-8">
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-emerald-950 shadow-sm aspect-[16/9]">
            <x-ui.responsive-picture
                :desktop="$post->hero_image_url"
                :mobile="$post->hero_image_mobile_url"
                :alt="$post->title"
                fallback-desktop="/images/samples/desktop/dest-hunza.svg"
                fallback-mobile="/images/samples/mobile/dest-hunza.svg"
                img-class="w-full h-full object-cover"
                loading="eager"
            />
        </div>

        <div class="prose prose-slate prose-lg max-w-none prose-headings:text-emerald-950 prose-a:text-amber-600 hover:prose-a:text-amber-700 prose-strong:text-emerald-950">
            {!! $post->body_html !!}
        </div>

        {{-- Tags & Share Bar --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-t border-b border-slate-200 py-5">
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($post->tags ?? [] as $tag)
                    <a
                        href="{{ route('blogs.index', ['q' => $tag]) }}"
                        class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-900 hover:border-amber-500 transition"
                    >
                        #{{ $tag }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                <span>Share:</span>
                <a
                    href="https://wa.me/?text={{ $shareText }}%20{{ $shareUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-slate-700 hover:border-emerald-700 hover:text-emerald-900 transition"
                >
                    WhatsApp
                </a>
                <a
                    href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-slate-700 hover:border-emerald-700 hover:text-emerald-900 transition"
                >
                    Facebook
                </a>
                <a
                    href="https://twitter.com/intent/tweet?text={{ $shareText }}&url={{ $shareUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-slate-700 hover:border-emerald-700 hover:text-emerald-900 transition"
                >
                    X
                </a>
            </div>
        </div>

        {{-- Call to Action --}}
        <div class="rounded-2xl bg-emerald-950 p-6 sm:p-8 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1.5">
                <p class="text-xs font-bold uppercase tracking-wider text-amber-400">Plan Your Journey</p>
                <h2 class="text-xl font-bold text-white">Inspired to Explore Pakistan?</h2>
                <p class="text-sm text-emerald-100/85">Browse our curated tour packages or ask our operations team for a tailored PKR/USD itinerary.</p>
            </div>
            <div class="flex flex-wrap gap-2 shrink-0">
                <x-ui.button href="{{ route('tours.index') }}" variant="accent">Explore Tours</x-ui.button>
                <x-ui.button href="/contact" variant="outline-light">Custom Quote</x-ui.button>
            </div>
        </div>
    </article>

    @if ($relatedPosts->isNotEmpty())
        <section class="border-t border-slate-200 bg-slate-50 py-12">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Keep Reading</p>
                        <h2 class="text-2xl font-bold text-emerald-950">Related Articles</h2>
                    </div>
                    <a href="{{ route('blogs.index') }}" class="text-sm font-bold text-amber-600 hover:text-amber-700">All Blogs &rarr;</a>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    @foreach ($relatedPosts as $rel)
                        <article class="group overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs hover:border-amber-600/50 transition flex flex-col justify-between">
                            <div>
                                <a href="{{ $rel->publicUrl() }}" class="block aspect-[16/10] w-full overflow-hidden bg-emerald-950 relative">
                                    <x-ui.responsive-picture
                                        :desktop="$rel->hero_image_url"
                                        :mobile="$rel->hero_image_mobile_url"
                                        :alt="$rel->title"
                                        fallback-desktop="/images/samples/desktop/dest-hunza.svg"
                                        fallback-mobile="/images/samples/mobile/dest-hunza.svg"
                                        img-class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                    />
                                </a>
                                <div class="p-4 space-y-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">{{ $rel->categoryLabel() }}</span>
                                    <h3 class="text-base font-bold text-emerald-950 group-hover:text-amber-600 transition-colors">
                                        <a href="{{ $rel->publicUrl() }}">{{ $rel->title }}</a>
                                    </h3>
                                </div>
                            </div>
                            <div class="px-4 pb-4">
                                <a href="{{ $rel->publicUrl() }}" class="text-xs font-bold text-amber-600 hover:text-amber-700">Read Article &rarr;</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
