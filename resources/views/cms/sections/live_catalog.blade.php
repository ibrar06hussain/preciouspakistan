@php
    $catalogSource = strtolower(trim((string) ($config['catalog_source'] ?? 'auto')));
    $heading = $config['heading'] ?? null;
    $eyebrow = $config['eyebrow'] ?? null;
    $subtitle = $config['subtitle'] ?? null;
    $icon = $config['icon'] ?? null;
    $iconUrl = filled($config['icon_image_url'] ?? null)
        ? \App\Modules\Media\Services\ResponsiveImageService::resolveUrl($config['icon_image_url'])
        : null;
    $hasHeader = filled($heading) || filled($eyebrow) || filled($subtitle) || filled($icon) || filled($iconUrl);

    $resolvedPartial = null;
    $resolvedData = [];

    if ($catalogSource === 'auto' && ! empty($liveCatalogPartial ?? null)) {
        $resolvedPartial = $liveCatalogPartial;
        $resolvedData = is_array($liveCatalogData ?? null) ? $liveCatalogData : [];
    } else {
        $pageSlug = isset($page) && $page ? strtolower(trim((string) $page->slug)) : '';
        $effectiveSource = $catalogSource;

        if ($effectiveSource === 'auto') {
            if ($pageSlug === 'treks') {
                $effectiveSource = 'treks';
            } elseif ($pageSlug === 'destinations') {
                $effectiveSource = 'destinations';
            } elseif ($pageSlug === 'fleet') {
                $effectiveSource = 'fleet';
            } elseif ($pageSlug === 'digital-nomads') {
                $effectiveSource = 'nomads';
            } elseif ($pageSlug === 'blogs') {
                $effectiveSource = 'blogs';
            } elseif (array_key_exists($pageSlug, \App\Modules\Tours\Models\Tour::CATEGORY_LANDING_PAGES)) {
                $effectiveSource = 'tours_category';
            } elseif (array_key_exists($pageSlug, \App\Modules\Destinations\Models\Destination::ROOT_SLUG_ALIASES)) {
                $effectiveSource = 'destination_profile';
            } else {
                $effectiveSource = 'tours';
            }
        }

        if ($effectiveSource === 'tours_category') {
            $categoryPage = \App\Modules\Tours\Models\Tour::CATEGORY_LANDING_PAGES[$pageSlug] ?? null;
            $filters = [
                'q' => null,
                'only_tours' => true,
                'category' => $categoryPage['category'] ?? null,
                'region' => null,
                'destination' => null,
                'difficulty' => null,
                'guests' => null,
                'nomad' => false,
                'sort' => 'featured',
            ];
            $search = app(\App\Modules\Tours\Services\TourSearchService::class);
            $resolvedPartial = 'cms.partials.catalog.tours_catalog';
            $resolvedData = [
                'tours' => $search->searchPublished($filters),
                'regions' => \App\Modules\Destinations\Models\Region::query()->where('is_active', true)->orderBy('sort_order')->get(),
                'destinations' => \App\Modules\Destinations\Models\Destination::query()->where('is_active', true)->orderBy('name')->get(),
                'filters' => $filters,
                'categoryPage' => $categoryPage,
            ];
        } elseif ($effectiveSource === 'tours') {
            $categoryFilter = filled($config['category_filter'] ?? null)
                ? strtolower(trim((string) $config['category_filter']))
                : null;
            $destinationFilter = filled($config['destination_slug'] ?? null)
                ? strtolower(trim((string) $config['destination_slug']))
                : null;
            $filters = [
                'q' => null,
                'only_tours' => true,
                'category' => $categoryFilter,
                'region' => null,
                'destination' => $destinationFilter,
                'difficulty' => null,
                'guests' => null,
                'nomad' => false,
                'sort' => 'featured',
            ];
            $search = app(\App\Modules\Tours\Services\TourSearchService::class);
            $resolvedPartial = 'cms.partials.catalog.tours_catalog';
            $resolvedData = [
                'tours' => $search->searchPublished($filters),
                'regions' => \App\Modules\Destinations\Models\Region::query()->where('is_active', true)->orderBy('sort_order')->get(),
                'destinations' => \App\Modules\Destinations\Models\Destination::query()->where('is_active', true)->orderBy('name')->get(),
                'filters' => $filters,
                'categoryPage' => null,
            ];
        } elseif ($effectiveSource === 'treks') {
            $filters = [
                'q' => null,
                'only_treks' => true,
                'trek_grade' => null,
                'region' => null,
                'destination' => null,
                'difficulty' => null,
                'sort' => 'featured',
            ];
            $search = app(\App\Modules\Tours\Services\TourSearchService::class);
            $resolvedPartial = 'cms.partials.catalog.treks_catalog';
            $resolvedData = [
                'treks' => $search->searchPublished($filters),
                'regions' => \App\Modules\Destinations\Models\Region::query()->where('is_active', true)->orderBy('sort_order')->get(),
                'destinations' => \App\Modules\Destinations\Models\Destination::query()->where('is_active', true)->orderBy('name')->get(),
                'filters' => $filters,
            ];
        } elseif ($effectiveSource === 'destinations') {
            $geo = app(\App\Modules\Destinations\Services\GeoSearchService::class);
            $destinations = $geo->searchDestinations([]);
            $resolvedPartial = 'cms.partials.catalog.destinations_catalog';
            $resolvedData = [
                'regions' => \App\Modules\Destinations\Models\Region::query()
                    ->where('is_active', true)
                    ->withCount(['destinations' => fn ($q) => $q->where('is_active', true)])
                    ->orderBy('sort_order')
                    ->orderBy('name')
                    ->get(),
                'districts' => \App\Modules\Destinations\Models\District::query()->where('is_active', true)->orderBy('name')->get(),
                'destinations' => $destinations,
                'selectedRegionSlug' => null,
                'selectedDistrictSlug' => null,
                'searchQuery' => null,
                'featuredOnly' => false,
                'geoJson' => $geo->buildGeoJson($destinations),
            ];
        } elseif ($effectiveSource === 'destination_profile') {
            $targetSlug = \App\Modules\Destinations\Models\Destination::ROOT_SLUG_ALIASES[$pageSlug] ?? $pageSlug;
            $destination = \App\Modules\Destinations\Models\Destination::query()
                ->where('is_active', true)
                ->where(function ($q) use ($targetSlug, $pageSlug): void {
                    $q->where('slug', $targetSlug);
                    if ($targetSlug !== $pageSlug) {
                        $q->orWhere('slug', $pageSlug);
                    }
                })
                ->with([
                    'region.country',
                    'district',
                    'attractions' => fn ($q) => $q->where('is_active', true)->orderBy('name'),
                ])
                ->first();

            if ($destination !== null) {
                $geo = app(\App\Modules\Destinations\Services\GeoSearchService::class);
                $nearbyAttractions = $geo->nearbyAttractions($destination, 120.0, 12);
                $attractionModels = $nearbyAttractions->pluck('attraction');
                $resolvedPartial = 'cms.partials.catalog.destination_profile';
                $resolvedData = [
                    'destination' => $destination,
                    'nearbyAttractions' => $nearbyAttractions,
                    'relatedTours' => $geo->relatedToursForDestination($destination),
                    'geoJson' => $geo->buildGeoJson(collect([$destination]), $attractionModels),
                ];
            }
        } elseif ($effectiveSource === 'fleet') {
            $vehicles = \App\Modules\Fleet\Models\Vehicle::query()
                ->where('status', \App\Modules\Fleet\Models\Vehicle::STATUS_ACTIVE)
                ->with(['seasonalRates' => fn ($q) => $q->where('is_active', true)->orderBy('valid_from')])
                ->orderBy('passenger_capacity')
                ->orderBy('name')
                ->get();
            $resolvedPartial = 'cms.partials.catalog.fleet_catalog';
            $resolvedData = [
                'vehicles' => $vehicles,
                'filters' => [
                    'passengers' => null,
                    'route' => null,
                    'fuel_mode' => null,
                    'transmission' => null,
                    'drivetrain' => null,
                    'start_date' => null,
                ],
            ];
        } elseif ($effectiveSource === 'nomads') {
            $locations = \App\Modules\Nomads\Models\NomadLocation::query()
                ->where('status', \App\Modules\Nomads\Models\NomadLocation::STATUS_ACTIVE)
                ->with([
                    'destination.region',
                    'facilities' => fn ($q) => $q->where('is_active', true)->with(['rates' => fn ($rq) => $rq->where('is_active', true)->orderBy('valid_from')]),
                ])
                ->orderBy('name')
                ->get();
            $nomadTours = \App\Modules\Tours\Models\Tour::query()
                ->where('status', \App\Modules\Tours\Models\Tour::STATUS_PUBLISHED)
                ->where('supports_nomad_addon', true)
                ->orderByDesc('is_featured')
                ->get();
            $resolvedPartial = 'cms.partials.catalog.nomads_catalog';
            $resolvedData = [
                'locations' => $locations,
                'nomadTours' => $nomadTours,
            ];
        } elseif ($effectiveSource === 'blogs') {
            $posts = \Illuminate\Support\Facades\Schema::hasTable('blog_posts')
                ? \App\Modules\Blog\Models\BlogPost::query()
                    ->published()
                    ->orderByDesc('is_featured')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->paginate(9)
                : collect();
            $resolvedPartial = 'cms.partials.catalog.blogs_catalog';
            $resolvedData = [
                'posts' => $posts,
                'filters' => ['q' => null, 'category' => null],
            ];
        }
    }
@endphp

<section class="{{ $styleClass ?? '' }}">
    @if ($hasHeader)
        <div class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
            <x-ui.section-heading
                :eyebrow="$eyebrow"
                :title="$heading ?: ''"
                :subtitle="$subtitle"
                :icon="$icon"
                :icon-url="$iconUrl"
                :dark="$isDarkStyle ?? false"
            />
        </div>
    @endif

    @if ($resolvedPartial && view()->exists($resolvedPartial))
        @include($resolvedPartial, $resolvedData)
    @endif
</section>
