@php
    $colsClass = match ((int) ($config['columns'] ?? 3)) {
        2 => 'sm:grid-cols-2',
        4 => 'sm:grid-cols-2 lg:grid-cols-4',
        default => 'sm:grid-cols-2 lg:grid-cols-3',
    };
@endphp
<section class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <x-ui.section-heading
            :eyebrow="$config['eyebrow'] ?? null"
            :title="$config['heading'] ?? ''"
            :subtitle="$config['subtitle'] ?? null"
            :icon="$config['icon'] ?? null"
            :icon-url="$config['icon_image_url'] ?? null"
            :dark="$isDarkStyle"
        />

        <div class="mt-8 grid grid-cols-1 gap-6 {{ $colsClass }}">
            @foreach ($config['cards'] ?? [] as $card)
                @php
                    $cardCtaLabel = $card['cta_label'] ?? $card['link_label'] ?? null;
                    $cardCtaHref = $card['cta_href'] ?? $card['link_href'] ?? null;
                    $cardImage = filled($card['image_url'] ?? null)
                        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($card['image_url'])
                        : null;
                @endphp
                <x-ui.card :dark="$isDarkStyle" class="flex flex-col justify-between space-y-4 overflow-hidden">
                    <div class="space-y-3">
                        @if (filled($cardImage))
                            <div class="-mx-6 -mt-6 mb-4 overflow-hidden bg-emerald-950 aspect-[16/10]">
                                <img src="{{ $cardImage }}" alt="{{ $card['title'] ?? '' }}" loading="lazy" decoding="async" fetchpriority="low" class="h-full w-full object-cover">
                            </div>
                        @endif

                        @if (filled($card['icon'] ?? null) || filled($card['icon_image_url'] ?? null))
                            <div>
                                <x-ui.section-icon
                                    :name="$card['icon'] ?? null"
                                    :custom-url="$card['icon_image_url'] ?? null"
                                    :tone="$isDarkStyle ? 'dark' : 'amber'"
                                />
                            </div>
                        @endif

                        @if (filled($card['badge'] ?? null))
                            <x-ui.badge :tone="($card['is_sample'] ?? false) ? 'demo' : 'emerald'">{{ $card['badge'] }}</x-ui.badge>
                        @endif
                        <h3 class="text-lg font-bold {{ $isDarkStyle ? 'text-white' : 'text-slate-900' }}">{{ $card['title'] ?? '' }}</h3>
                        @if (filled($card['body'] ?? null))
                            <p class="text-sm leading-relaxed {{ $isDarkStyle ? 'text-emerald-100/90' : 'text-slate-600' }}">{{ $card['body'] }}</p>
                        @endif
                    </div>
                    @if (filled($cardCtaLabel) && filled($cardCtaHref))
                        <div>
                            <x-ui.button href="{{ $cardCtaHref }}" :variant="$isDarkStyle ? 'outline-light' : 'outline'" size="sm">{{ $cardCtaLabel }}</x-ui.button>
                        </div>
                    @endif
                </x-ui.card>
            @endforeach
        </div>
    </div>
</section>
