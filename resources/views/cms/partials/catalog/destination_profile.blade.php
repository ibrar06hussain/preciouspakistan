<section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
    <div class="lg:col-span-8 space-y-8">
        @if (filled($destination->description_html))
            <x-ui.card class="space-y-3">
                <h2 class="text-xl font-bold text-slate-900">About {{ $destination->name }}</h2>
                <div class="space-y-3 text-sm leading-relaxed text-slate-700">
                    {!! $destination->description_html !!}
                </div>
            </x-ui.card>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-3 text-sm font-bold text-slate-900">
                Location &amp; Nearby Attractions Map
            </div>
            <div
                data-leaflet-map
                data-center-lat="{{ $destination->latitude ?? 33.6844 }}"
                data-center-lng="{{ $destination->longitude ?? 73.0479 }}"
                data-zoom="9"
                data-geojson-id="destination-detail-geojson"
                class="h-80 w-full z-0"
                role="region"
                aria-label="Map of {{ $destination->name }} and nearby attractions"
            ></div>
            <script id="destination-detail-geojson" type="application/json">{!! json_encode($geoJson, JSON_UNESCAPED_SLASHES) !!}</script>
        </div>

        <div class="space-y-4">
            <h2 class="text-xl font-bold text-slate-900">Attractions &amp; Nearby Highlights</h2>

            @if ($nearbyAttractions->isEmpty())
                <x-ui.card>
                    <p class="text-sm text-slate-600">No attractions have been cataloged near {{ $destination->name }} yet.</p>
                </x-ui.card>
            @else
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($nearbyAttractions as $entry)
                        @php
                            $attr = $entry['attraction'];
                        @endphp
                        <x-ui.card class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <x-ui.badge tone="amber">{{ \App\Modules\Destinations\Models\Attraction::CATEGORIES[$attr->category] ?? ucfirst($attr->category) }}</x-ui.badge>
                                <span class="text-xs font-semibold text-slate-600">
                                    @if ($entry['is_local'])
                                        In {{ $destination->name }}
                                    @elseif ($entry['distance_km'] !== null)
                                        ~{{ $entry['distance_km'] }} km away
                                    @endif
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-slate-900">{{ $attr->name }}</h3>
                            <p class="text-xs leading-relaxed text-slate-600">{{ $attr->summary }}</p>
                        </x-ui.card>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <aside class="lg:col-span-4 space-y-6">
        <x-ui.card class="space-y-4">
            <x-ui.badge tone="emerald">Related Tours</x-ui.badge>
            <h2 class="text-lg font-bold text-slate-900">Tours Visiting {{ $destination->name }}</h2>
            @if ($relatedTours->isEmpty())
                <p class="text-sm text-slate-600">
                    No published tour packages are currently linked to {{ $destination->name }}. Request a bespoke itinerary below.
                </p>
            @else
                <div class="space-y-3">
                    @foreach ($relatedTours as $tour)
                        <a href="{{ $tour->publicUrl() }}" class="block rounded-xl border border-slate-200 bg-slate-50 p-3.5 hover:border-emerald-400 transition">
                            <p class="text-sm font-bold text-slate-900">{{ $tour->title }}</p>
                            <p class="mt-1 text-xs text-slate-600">
                                {{ $tour->duration_days }} Days / {{ $tour->duration_nights }} Nights &bull; {{ $tour->displayPrice('PKR') }}
                            </p>
                        </a>
                    @endforeach
                </div>
            @endif
            <x-ui.button href="/contact" variant="primary" class="w-full">
                Request Custom {{ $destination->name }} Quote
            </x-ui.button>
        </x-ui.card>
    </aside>
</section>
