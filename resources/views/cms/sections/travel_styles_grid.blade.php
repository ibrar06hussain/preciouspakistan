@php
    $styles = is_array($config['styles'] ?? null) && $config['styles'] !== []
        ? $config['styles']
        : [
            [
                'title' => 'Sightseeing',
                'tagline' => 'Scenic valleys, alpine lakes & panoramic passes',
                'href' => '/tours?category=sightseeing',
                'image' => '/images/samples/desktop/dest-hunza.svg',
                'featured' => true,
            ],
            [
                'title' => 'Cultural & Religious',
                'tagline' => 'Heritage forts, Silk Road & sacred landmarks',
                'href' => '/tours?category=culture',
                'image' => '/images/samples/desktop/tour-hunza.svg',
                'featured' => false,
            ],
            [
                'title' => 'Honeymoon',
                'tagline' => 'Private luxury stays in Hunza, Skardu & Swat',
                'href' => '/tours?category=honeymoon',
                'image' => '/images/samples/desktop/hotel-mountain.svg',
                'featured' => false,
            ],
            [
                'title' => 'Group Tours',
                'tagline' => 'Curated small-group & family departures',
                'href' => '/tours?category=group',
                'image' => '/images/samples/desktop/car-prado.svg',
                'featured' => false,
            ],
            [
                'title' => 'Hiking & Trekking',
                'tagline' => 'Base camp expeditions & high-altitude passes',
                'href' => '/treks',
                'image' => '/images/samples/desktop/tour-hunza.svg',
                'featured' => false,
            ],
        ];
@endphp

<section id="travel-style" class="{{ $styleClass }}">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <x-ui.section-heading
            :eyebrow="$config['eyebrow'] ?? 'Find Your Journey'"
            :title="$config['heading'] ?? 'Travel Style'"
            :subtitle="$config['subtitle'] ?? 'Choose how you want to experience Pakistan — from private scenic escapes to guided alpine treks.'"
            :icon="$config['icon'] ?? null"
            :icon-url="$config['icon_image_url'] ?? null"
            :dark="$isDarkStyle"
            align="center"
        />

        <div class="mt-9 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($styles as $idx => $item)
                @php $isFeatured = $idx === 0 || (bool) ($item['featured'] ?? false); @endphp
                <a
                    href="{{ $item['href'] ?? '/tours' }}"
                    class="group relative overflow-hidden rounded-2xl bg-emerald-950 shadow-sm hover:shadow-xl transition {{ $isFeatured ? 'sm:col-span-2 lg:col-span-2 min-h-[260px]' : 'min-h-[240px]' }}"
                >
                    <img
                        src="{{ \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($item['image'] ?? null, '/images/samples/desktop/dest-hunza.svg') }}"
                        alt="{{ $item['title'] ?? 'Travel Style' }}"
                        loading="lazy"
                        decoding="async"
                        fetchpriority="low"
                        class="absolute inset-0 h-full w-full object-cover opacity-80 group-hover:scale-105 transition duration-500"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-emerald-950/90 via-emerald-950/40 to-transparent"></div>
                    <div class="relative z-10 flex h-full flex-col justify-end p-6">
                        @if (filled($item['icon'] ?? null) || filled($item['icon_image_url'] ?? null))
                            <div class="mb-3">
                                <x-ui.section-icon
                                    :name="$item['icon'] ?? null"
                                    :custom-url="$item['icon_image_url'] ?? null"
                                    size="sm"
                                    tone="dark"
                                />
                            </div>
                        @else
                            <span class="inline-block w-10 h-1 rounded-full bg-amber-600 mb-3 group-hover:w-16 transition-all"></span>
                        @endif
                        <h3 class="text-xl sm:text-2xl font-extrabold text-white tracking-tight">
                            {{ $item['title'] ?? '' }}
                        </h3>
                        @if (filled($item['tagline'] ?? null))
                            <p class="mt-1 text-xs sm:text-sm text-emerald-100/90">
                                {{ $item['tagline'] }}
                            </p>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
