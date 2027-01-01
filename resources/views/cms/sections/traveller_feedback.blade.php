@php
    $limit = max(4, min(12, (int) ($config['limit'] ?? 10)));
    $allowSubmissions = array_key_exists('allow_submissions', $config) ? (bool) $config['allow_submissions'] : true;
    $hasTable = \Illuminate\Support\Facades\Schema::hasTable('traveller_reviews');

    $reviews = $hasTable
        ? \App\Modules\Communications\Models\TravellerReview::query()
            ->approved()
            ->orderByDesc('is_featured')
            ->orderByDesc('reviewed_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
        : collect();

    $totalApproved = $hasTable
        ? \App\Modules\Communications\Models\TravellerReview::query()->approved()->count()
        : 0;

    $averageRating = $totalApproved > 0
        ? round((float) \App\Modules\Communications\Models\TravellerReview::query()->approved()->avg('rating'), 1)
        : 5.0;

    $hasReviewErrors = $errors->hasAny(['traveler_name', 'traveler_email', 'traveler_origin', 'trip_name', 'rating', 'feedback']);
@endphp

<section
    id="traveller-feedback"
    class="{{ $styleClass }}"
    x-data="{
        modalOpen: {{ $hasReviewErrors ? 'true' : 'false' }},
        rating: {{ (int) old('rating', 5) }},
        hoverRating: 0,
    }"
    @keydown.escape.window="modalOpen = false"
>
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <x-ui.section-heading
                :eyebrow="$config['eyebrow'] ?? 'Verified Guest Stories'"
                :title="$config['heading'] ?? 'Traveller Feedback'"
                :subtitle="$config['subtitle'] ?? 'Real experiences shared by guests who explored Pakistan with our local guides and fleet.'"
                :icon="$config['icon'] ?? null"
                :icon-url="$config['icon_image_url'] ?? null"
                :dark="$isDarkStyle"
            />

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @if ($totalApproved > 0)
                    <div class="inline-flex items-center gap-2 rounded-xl border border-amber-500/30 bg-amber-50/90 px-3.5 py-2 text-xs font-bold text-emerald-950 shadow-2xs">
                        <span class="flex items-center gap-0.5 text-amber-500" aria-hidden="true">
                            @for ($s = 1; $s <= 5; $s++)
                                <svg class="h-4 w-4 {{ $s <= round($averageRating) ? 'fill-current' : 'text-amber-200 fill-current' }}" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                            @endfor
                        </span>
                        <span>{{ number_format($averageRating, 1) }} / 5</span>
                        <span class="font-medium text-slate-600">({{ $totalApproved }} {{ \Illuminate\Support\Str::plural('review', $totalApproved) }})</span>
                    </div>
                @endif

                @if ($allowSubmissions)
                    <button
                        type="button"
                        @click="modalOpen = true"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 px-4 py-2 text-xs font-bold text-white shadow-xs transition cursor-pointer"
                    >
                        <svg class="h-4 w-4 text-amber-300 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                        </svg>
                        <span>Share Your Feedback</span>
                    </button>
                @endif
            </div>
        </div>

        @if (session('review_status'))
            <div class="mt-5 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                {{ session('review_status') }}
            </div>
        @endif

        @if ($reviews->isNotEmpty())
            <x-ui.horizontal-slider label="Traveller Feedback" :interval="4500">
                @foreach ($reviews as $review)
                    @php
                        $stars = max(1, min(5, (int) $review->rating));
                        $avatarUrl = filled($review->avatar_url)
                            ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($review->avatar_url)
                            : null;
                    @endphp
                    <article class="w-[86%] sm:w-[46%] lg:w-[31.5%] shrink-0 snap-start rounded-2xl border border-slate-200 bg-white p-5 shadow-xs hover:border-amber-600/50 hover:shadow-md transition flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-0.5" aria-label="{{ $stars }} out of 5 stars">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <svg class="h-4 w-4 {{ $s <= $stars ? 'text-amber-500' : 'text-slate-200' }} fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                        </svg>
                                    @endfor
                                    <span class="ml-1.5 text-xs font-bold text-slate-700">{{ $stars }}.0</span>
                                </div>
                                @if ($review->reviewed_at)
                                    <span class="text-[11px] font-medium text-slate-400">{{ $review->reviewed_at->format('M Y') }}</span>
                                @endif
                            </div>

                            <blockquote class="text-sm leading-relaxed text-slate-700">
                                &ldquo;{{ $review->feedback }}&rdquo;
                            </blockquote>
                        </div>

                        <div class="flex items-center gap-3 border-t border-slate-100 pt-3">
                            @if (filled($avatarUrl))
                                <img
                                    src="{{ $avatarUrl }}"
                                    alt="{{ $review->traveler_name }}"
                                    loading="lazy"
                                    decoding="async"
                                    class="h-10 w-10 rounded-full object-cover border border-emerald-200 shrink-0"
                                >
                            @else
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-xs font-bold text-amber-300" aria-hidden="true">
                                    {{ $review->initials() }}
                                </span>
                            @endif

                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-emerald-950">{{ $review->traveler_name }}</p>
                                <p class="truncate text-xs text-slate-500">
                                    {{ $review->traveler_origin ?: 'Verified Traveller' }}
                                    @if (filled($review->trip_name))
                                        &bull; {{ $review->trip_name }}
                                    @endif
                                </p>
                            </div>
                        </div>
                    </article>
                @endforeach
            </x-ui.horizontal-slider>
        @else
            <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-600">
                Be the first traveller to share your journey experience with Precious Pakistan!
            </div>
        @endif
    </div>

    {{-- Public "Share Your Feedback" Modal --}}
    @if ($allowSubmissions)
        <div
            x-show="modalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-xs"
            @click.self="modalOpen = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-slate-200 space-y-5 max-h-[90vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-amber-600">Rate Your Journey</p>
                        <h3 class="text-xl font-bold text-emerald-950">Share Your Feedback</h3>
                    </div>
                    <button type="button" @click="modalOpen = false" aria-label="Close modal" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('reviews.store') }}" class="space-y-4">
                    @csrf
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website_url" tabindex="-1" autocomplete="off">
                    </div>

                    {{-- Interactive Star Selector --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Your Star Rating *</label>
                        <input type="hidden" name="rating" :value="rating">
                        <div class="flex items-center gap-1">
                            @for ($s = 1; $s <= 5; $s++)
                                <button
                                    type="button"
                                    @click="rating = {{ $s }}"
                                    @mouseenter="hoverRating = {{ $s }}"
                                    @mouseleave="hoverRating = 0"
                                    aria-label="{{ $s }} stars"
                                    class="p-0.5 transition-transform hover:scale-110 cursor-pointer focus:outline-none"
                                >
                                    <svg
                                        class="h-7 w-7 fill-current transition-colors"
                                        :class="(hoverRating || rating) >= {{ $s }} ? 'text-amber-500' : 'text-slate-200'"
                                        viewBox="0 0 20 20"
                                    >
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                </button>
                            @endfor
                            <span class="ml-2 text-xs font-bold text-slate-600" x-text="rating + ' / 5 Stars'"></span>
                        </div>
                        @error('rating')
                            <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="rev-name" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Your Name *</label>
                            <input id="rev-name" type="text" name="traveler_name" value="{{ old('traveler_name') }}" required maxlength="120" placeholder="e.g. Sarah Ahmed" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            @error('traveler_name')
                                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="space-y-1">
                            <label for="rev-origin" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Country / City</label>
                            <input id="rev-origin" type="text" name="traveler_origin" value="{{ old('traveler_origin') }}" maxlength="120" placeholder="e.g. London, UK" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="rev-trip" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Trip / Tour Taken</label>
                            <input id="rev-trip" type="text" name="trip_name" value="{{ old('trip_name') }}" maxlength="160" placeholder="e.g. Hunza & Skardu Tour" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                        </div>
                        <div class="space-y-1">
                            <label for="rev-email" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Email (Private, Optional)</label>
                            <input id="rev-email" type="email" name="traveler_email" value="{{ old('traveler_email') }}" maxlength="160" placeholder="you@example.com" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">
                            @error('traveler_email')
                                <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="rev-feedback" class="block text-xs font-bold uppercase tracking-wider text-slate-700">Your Experience *</label>
                        <textarea id="rev-feedback" name="feedback" rows="4" required maxlength="1200" placeholder="Tell fellow travellers about your guide, hotels, vehicle, and favorite moments..." class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900">{{ old('feedback') }}</textarea>
                        @error('feedback')
                            <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="modalOpen = false" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-lg bg-amber-600 hover:bg-amber-700 px-5 py-2 text-xs font-bold text-white shadow-xs cursor-pointer">
                            Submit Review
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
