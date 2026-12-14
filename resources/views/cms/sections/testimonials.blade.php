<section class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <x-ui.section-heading
            :eyebrow="$config['eyebrow'] ?? null"
            :title="$config['heading'] ?? 'Traveler Perspectives'"
            :icon="$config['icon'] ?? null"
            :icon-url="$config['icon_image_url'] ?? null"
            :dark="$isDarkStyle"
        />

        <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach ($config['items'] ?? [] as $item)
                @php
                    $rating = max(1, min(5, (int) ($item['rating'] ?? 5)));
                    $avatarUrl = filled($item['avatar_url'] ?? null)
                        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($item['avatar_url'])
                        : null;
                @endphp
                <x-ui.card class="flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-0.5 text-amber-500" aria-label="{{ $rating }} out of 5 stars">
                                @for ($s = 0; $s < $rating; $s++)
                                    <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20" aria-hidden="true">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                @endfor
                            </div>
                            @if ($item['is_sample'] ?? false)
                                <x-ui.badge tone="demo">Sample</x-ui.badge>
                            @endif
                        </div>
                        <blockquote class="text-sm leading-relaxed text-slate-700">&ldquo;{{ $item['quote'] ?? '' }}&rdquo;</blockquote>
                    </div>
                    <div class="flex items-center gap-3 border-t border-slate-100 pt-3">
                        @if (filled($avatarUrl))
                            <img src="{{ $avatarUrl }}" alt="{{ $item['author_name'] ?? '' }}" loading="lazy" decoding="async" fetchpriority="low" class="h-10 w-10 rounded-full object-cover border border-emerald-200 shrink-0">
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-900">{{ $item['author_name'] ?? '' }}</p>
                            <p class="truncate text-xs text-slate-600">{{ $item['author_origin'] ?? '' }} @if (filled($item['trip_context'] ?? null)) &bull; {{ $item['trip_context'] }} @endif</p>
                        </div>
                    </div>
                </x-ui.card>
            @endforeach
        </div>
    </div>
</section>
