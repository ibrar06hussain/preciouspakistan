<section class="{{ $styleClass }}">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 text-center space-y-4">
        @if (filled($config['icon'] ?? null) || filled($config['icon_image_url'] ?? null))
            <div class="flex justify-center">
                <x-ui.section-icon
                    :name="$config['icon'] ?? null"
                    :custom-url="$config['icon_image_url'] ?? null"
                    :tone="$isDarkStyle ? 'dark' : 'amber'"
                />
            </div>
        @endif
        @if (filled($config['heading'] ?? null))
            <h2 class="text-xl font-bold {{ $isDarkStyle ? 'text-white' : 'text-slate-900' }}">{{ $config['heading'] }}</h2>
        @endif
        @if (filled($config['subtitle'] ?? null))
            <p class="text-sm {{ $isDarkStyle ? 'text-emerald-100/85' : 'text-slate-600' }}">{{ $config['subtitle'] }}</p>
        @endif
        <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
            @foreach ($config['links'] ?? [] as $link)
                @php
                    $linkIconUrl = filled($link['icon_image_url'] ?? null)
                        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($link['icon_image_url'])
                        : null;
                    $linkSvg = ! $linkIconUrl
                        ? \App\Modules\Cms\Support\SectionIconRegistry::svgMarkup($link['icon'] ?? null)
                        : null;
                @endphp
                <a
                    href="{{ $link['url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 hover:border-emerald-700 hover:text-emerald-900 shadow-xs transition"
                >
                    @if (filled($linkIconUrl))
                        <img src="{{ $linkIconUrl }}" alt="" class="h-4 w-4 rounded object-contain" loading="lazy" decoding="async" fetchpriority="low">
                    @elseif (filled($linkSvg))
                        <svg class="h-4 w-4 text-emerald-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            {!! $linkSvg !!}
                        </svg>
                    @endif
                    <span>{{ $link['label'] ?? ucfirst((string) ($link['platform'] ?? 'Link')) }}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>
