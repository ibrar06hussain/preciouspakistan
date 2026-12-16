<?php

namespace App\Modules\Tours\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cms\Services\PageRendererService;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Destinations\Models\Region;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Services\TourSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class PublicTourController extends Controller
{
    public function index(Request $request, TourSearchService $search, PageRendererService $renderer): View|RedirectResponse
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString() ?: null,
            'only_tours' => true,
            'category' => $request->string('category')->lower()->trim()->toString() ?: null,
            'region' => $request->string('region')->lower()->trim()->toString() ?: null,
            'destination' => $request->string('destination')->lower()->trim()->toString() ?: null,
            'difficulty' => $request->string('difficulty')->lower()->trim()->toString() ?: null,
            'guests' => $request->filled('guests') ? max(1, $request->integer('guests')) : null,
            'nomad' => $request->boolean('nomad'),
            'sort' => $request->string('sort')->trim()->toString() ?: 'featured',
        ];

        if (($filters['category'] ?? null) === 'trekking') {
            return redirect()->route('treks.index');
        }

        $viewData = [
            'tours' => $search->searchPublished($filters),
            'regions' => Region::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'destinations' => Destination::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'categoryPage' => null,
        ];

        $cms = $renderer->resolvePublishedBySlug('tours');
        if ($cms !== null) {
            return view('cms.page', [
                'page' => $cms['page'],
                'version' => $cms['version'],
                'isPreview' => false,
                'liveCatalogPartial' => 'cms.partials.catalog.tours_catalog',
                'liveCatalogData' => $viewData,
            ]);
        }

        return view('tours.index', $viewData);
    }

    public function categoryPage(Request $request, TourSearchService $search, PageRendererService $renderer, string $categorySlug): View|RedirectResponse
    {
        $categoryPage = Tour::CATEGORY_LANDING_PAGES[$categorySlug] ?? null;
        abort_if($categoryPage === null, 404);

        if ($request->filled('category')) {
            $requestedCategory = $request->string('category')->lower()->trim()->toString();
            if ($requestedCategory !== $categoryPage['category']) {
                $targetLanding = collect(Tour::CATEGORY_LANDING_PAGES)->firstWhere('category', $requestedCategory);
                $query = $request->except('category');

                return redirect()->to($targetLanding !== null
                    ? url('/'.$targetLanding['slug']).($query !== [] ? '?'.http_build_query($query) : '')
                    : route('tours.index', $request->query()));
            }
        } elseif ($request->has('category')) {
            return redirect()->route('tours.index', $request->except('category'));
        }

        $filters = [
            'q' => $request->string('q')->trim()->toString() ?: null,
            'only_tours' => true,
            'category' => $categoryPage['category'],
            'region' => $request->string('region')->lower()->trim()->toString() ?: null,
            'destination' => $request->string('destination')->lower()->trim()->toString() ?: null,
            'difficulty' => $request->string('difficulty')->lower()->trim()->toString() ?: null,
            'guests' => $request->filled('guests') ? max(1, $request->integer('guests')) : null,
            'nomad' => $request->boolean('nomad'),
            'sort' => $request->string('sort')->trim()->toString() ?: 'featured',
        ];

        $viewData = [
            'tours' => $search->searchPublished($filters),
            'regions' => Region::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'destinations' => Destination::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
            'categoryPage' => $categoryPage,
        ];

        $cms = $renderer->resolvePublishedBySlug($categoryPage['slug']);
        if ($cms !== null) {
            return view('cms.page', [
                'page' => $cms['page'],
                'version' => $cms['version'],
                'isPreview' => false,
                'liveCatalogPartial' => 'cms.partials.catalog.tours_catalog',
                'liveCatalogData' => $viewData,
            ]);
        }

        return view('tours.index', $viewData);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $tour = Tour::query()
            ->where('slug', strtolower(trim($slug)))
            ->where('status', Tour::STATUS_PUBLISHED)
            ->with([
                'destinations.region',
                'itineraryDays.destination',
                'itineraryDays.dayHotels' => fn ($q) => $q->with(['hotel.destination', 'roomType']),
                'packageTiers' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'stays.destination',
                'stays.stayHotels' => fn ($q) => $q->where('is_active', true)->with([
                    'hotel' => fn ($hq) => $hq->where('status', 'active')->with([
                        'destination',
                        'roomTypes' => fn ($rq) => $rq->where('is_active', true)->with(['rates' => fn ($rrq) => $rrq->where('is_active', true)->orderBy('valid_from')]),
                    ]),
                ]),
                'openDepartures',
            ])
            ->firstOrFail();

        if ($tour->isTrek()) {
            return redirect()->route('treks.show', ['slug' => $tour->slug], 301);
        }

        return view('tours.show', [
            'tour' => $tour,
        ]);
    }

    public function submitBookingEntry(string $slug, Request $request, TourSearchService $search): RedirectResponse
    {
        $tour = Tour::query()
            ->where('slug', strtolower(trim($slug)))
            ->where('status', Tour::STATUS_PUBLISHED)
            ->firstOrFail();

        $validated = $request->validate([
            'start_date' => ['required_without:departure_id', 'nullable', 'date'],
            'departure_id' => ['nullable', 'integer'],
            'guests' => ['required', 'integer', 'min:1', 'max:100'],
            'currency' => ['nullable', 'in:PKR,USD'],
        ]);

        try {
            $selection = $search->validateBookingEntry(
                tour: $tour,
                startDateInput: (string) ($validated['start_date'] ?? ''),
                guests: (int) $validated['guests'],
                departureId: filled($validated['departure_id'] ?? null) ? (int) $validated['departure_id'] : null,
                currency: (string) ($validated['currency'] ?? 'PKR'),
            );
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withInput()
                ->withErrors(['booking_entry' => $exception->getMessage()]);
        }

        $request->session()->put('precious.booking_entry', $selection);

        return back()->with(
            'booking_entry_status',
            sprintf(
                'Selection validated for %d traveler(s) (%s to %s, %s). Full hotel, fleet, Digital Nomad & checkout customization connects in Phases 6–9 — or submit an inquiry now.',
                $selection['guests'],
                $selection['start_date'],
                $selection['end_date'],
                $selection['currency']
            )
        );
    }
}
