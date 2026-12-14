@php
    $mediaType = $config['media_type'] ?? 'none';
    $imageUrl = filled($config['image_url'] ?? null)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($config['image_url'])
        : null;
    $videoUrl = $mediaType === 'video' && filled($config['video_url'] ?? null)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($config['video_url'])
        : null;
    $hasMedia = ($mediaType === 'video' && $videoUrl !== null) || ($mediaType === 'image' && $imageUrl !== null);
    $mediaPosition = $config['media_position'] ?? 'right';
    $isCentered = ($config['alignment'] ?? 'left') === 'center';
    $isSplit = $hasMedia && in_array($mediaPosition, ['left', 'right'], true);
    $isBackground = $hasMedia && $mediaPosition === 'background';
    $onDark = $isDarkStyle || $isBackground;
@endphp

<section class="{{ $isBackground ? 'relative overflow-hidden bg-emerald-950 text-white' : $styleClass }}">
    @if ($isBackground)
        <div class="absolute inset-0 z-0" aria-hidden="true">
            @if ($mediaType === 'video' && $videoUrl)
                <video
                    data-lazy-video="{{ $videoUrl }}"
                    @if ($imageUrl) poster="{{ $imageUrl }}" @endif
                    autoplay
                    muted
                    loop
                    playsinline
                    preload="none"
                    class="h-full w-full object-cover"
                ></video>
            @elseif ($imageUrl)
                <img src="{{ $imageUrl }}" alt="{{ $config['heading'] ?? '' }}" loading="lazy" decoding="async" fetchpriority="low" class="h-full w-full object-cover">
            @endif
            <div class="absolute inset-0 bg-emerald-950/75"></div>
        </div>
    @endif

    <div class="relative z-10 mx-auto {{ $isSplit ? 'max-w-7xl' : 'max-w-5xl' }} px-4 py-14 sm:px-6 lg:px-8">
        @if ($hasMedia && $mediaPosition === 'top')
            <div class="mb-8 overflow-hidden rounded-2xl border border-slate-200/80 shadow-md bg-emerald-950">
                @if ($mediaType === 'video' && $videoUrl)
                    <video data-lazy-video="{{ $videoUrl }}" @if ($imageUrl) poster="{{ $imageUrl }}" @endif controls playsinline preload="none" class="w-full max-h-[460px] object-cover"></video>
                @elseif ($imageUrl)
                    <img src="{{ $imageUrl }}" alt="{{ $config['heading'] ?? '' }}" loading="lazy" decoding="async" fetchpriority="low" class="w-full max-h-[460px] object-cover">
                @endif
            </div>
        @endif

        <div class="{{ $isSplit ? 'grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center' : '' }}">
            <div class="{{ $isSplit ? 'lg:col-span-7' : '' }} {{ (! $isSplit && $isCentered) ? 'text-center' : '' }}">
                @if (filled($config['icon'] ?? null) || filled($config['icon_image_url'] ?? null))
                    <div class="mb-3 {{ (! $isSplit && $isCentered) ? 'flex justify-center' : '' }}">
                        <x-ui.section-icon
                            :name="$config['icon'] ?? null"
                            :custom-url="$config['icon_image_url'] ?? null"
                            :tone="$onDark ? 'dark' : 'amber'"
                        />
                    </div>
                @endif

                @if (filled($config['eyebrow'] ?? null))
                    <p class="text-xs font-bold uppercase tracking-[0.18em] {{ $onDark ? 'text-amber-400' : 'text-emerald-800' }}">{{ $config['eyebrow'] }}</p>
                @endif

                @if (filled($config['heading'] ?? null))
                    <h2 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl {{ $onDark ? 'text-white' : 'text-slate-900' }}">
                        {{ $config['heading'] }}
                    </h2>
                @endif

                @if (filled($config['body_html'] ?? null))
                    <div class="mt-5 space-y-4 text-base leading-relaxed {{ $onDark ? 'text-emerald-50/90' : 'text-slate-700' }} [&_h3]:text-lg [&_h3]:font-bold [&_ul]:list-disc [&_ul]:pl-6 [&_ol]:list-decimal [&_ol]:pl-6 [&_a]:underline [&_a]:font-semibold">
                        {!! $config['body_html'] !!}
                    </div>
                @endif

                @if (filled($config['cta_label'] ?? null) || filled($config['secondary_cta_label'] ?? null))
                    <div class="mt-6 flex flex-wrap gap-3 {{ (! $isSplit && $isCentered) ? 'justify-center' : '' }}">
                        @if (filled($config['cta_label'] ?? null) && filled($config['cta_href'] ?? null))
                            <x-ui.button href="{{ $config['cta_href'] }}" variant="accent">{{ $config['cta_label'] }}</x-ui.button>
                        @endif
                        @if (filled($config['secondary_cta_label'] ?? null) && filled($config['secondary_cta_href'] ?? null))
                            <x-ui.button href="{{ $config['secondary_cta_href'] }}" :variant="$onDark ? 'outline-light' : 'outline'">{{ $config['secondary_cta_label'] }}</x-ui.button>
                        @endif
                    </div>
                @endif
            </div>

            @if ($isSplit)
                <div class="lg:col-span-5 {{ $mediaPosition === 'left' ? 'lg:order-first' : '' }}">
                    <div class="overflow-hidden rounded-2xl border border-emerald-900/15 bg-emerald-950 shadow-lg">
                        @if ($mediaType === 'video' && $videoUrl)
                            <video data-lazy-video="{{ $videoUrl }}" @if ($imageUrl) poster="{{ $imageUrl }}" @endif controls playsinline preload="none" class="w-full aspect-[16/10] object-cover"></video>
                        @elseif ($imageUrl)
                            <img src="{{ $imageUrl }}" alt="{{ $config['heading'] ?? '' }}" loading="lazy" decoding="async" fetchpriority="low" class="w-full aspect-[16/10] object-cover">
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
