@php
    $seoImage = filled($config['image_url'] ?? null)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($config['image_url'])
        : null;
@endphp
<section class="{{ $styleClass }}">
    <div class="mx-auto {{ filled($seoImage) ? 'max-w-7xl' : 'max-w-5xl' }} px-4 py-12 sm:px-6 lg:px-8">
        <div class="{{ filled($seoImage) ? 'grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center' : '' }}">
            <div class="{{ filled($seoImage) ? 'lg:col-span-7' : '' }} space-y-3">
                @if (filled($config['icon'] ?? null) || filled($config['icon_image_url'] ?? null))
                    <div>
                        <x-ui.section-icon
                            :name="$config['icon'] ?? null"
                            :custom-url="$config['icon_image_url'] ?? null"
                            :tone="$isDarkStyle ? 'dark' : 'amber'"
                        />
                    </div>
                @endif
                @if (filled($config['eyebrow'] ?? null))
                    <p class="text-xs font-bold uppercase tracking-[0.18em] {{ $isDarkStyle ? 'text-amber-400' : 'text-emerald-800' }}">{{ $config['eyebrow'] }}</p>
                @endif
                @if (filled($config['heading'] ?? null))
                    <h2 class="text-xl font-bold {{ $isDarkStyle ? 'text-white' : 'text-slate-900' }} sm:text-2xl">{{ $config['heading'] }}</h2>
                @endif
                @if (filled($config['body_html'] ?? null))
                    <div class="space-y-3 text-sm leading-relaxed {{ $isDarkStyle ? 'text-emerald-50/90' : 'text-slate-700' }} [&_h3]:font-bold [&_ul]:list-disc [&_ul]:pl-5">
                        {!! $config['body_html'] !!}
                    </div>
                @endif
            </div>

            @if (filled($seoImage))
                <div class="lg:col-span-5">
                    <div class="overflow-hidden rounded-2xl border border-emerald-900/15 bg-emerald-950 shadow-md">
                        <img src="{{ $seoImage }}" alt="{{ $config['heading'] ?? '' }}" loading="lazy" decoding="async" fetchpriority="low" class="w-full aspect-[16/10] object-cover">
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>
