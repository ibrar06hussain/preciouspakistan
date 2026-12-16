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

class PublicTrekController extends Controller
{
    public function index(Request $request, TourSearchService $search, PageRendererService $renderer): View
    {
        $filters = [
            'q' => $request->string('q')->trim()->toString() ?: null,
            'only_treks' => true,
            'trek_grade' => $request->string('grade')->lower()->trim()->toString() ?: null,
            'region' => $request->string('region')->lower()->trim()->toString() ?: null,
            'destination' => $request->string('destination')->lower()->trim()->toString() ?: null,
            'difficulty' => $request->string('difficulty')->lower()->trim()->toString() ?: null,
            'sort' => $request->string('sort')->trim()->toString() ?: 'featured',
        ];

        $viewData = [
            'treks' => $search->searchPublished($filters),
            'regions' => Region::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'destinations' => Destination::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $filters,
        ];

        $cms = $renderer->resolvePublishedBySlug('treks');
        if ($cms !== null) {
            return view('cms.page', [
                'page' => $cms['page'],
                'version' => $cms['version'],
                'isPreview' => false,
                'liveCatalogPartial' => 'cms.partials.catalog.treks_catalog',
                'liveCatalogData' => $viewData,
            ]);
        }

        return view('treks.index', $viewData);
    }

    public function show(string $slug): View|RedirectResponse
    {
        $trek = Tour::query()
            ->where('slug', strtolower(trim($slug)))
            ->where('status', Tour::STATUS_PUBLISHED)
            ->with([
                'destinations.region',
                'itineraryDays.destination',
                'openDepartures',
            ])
            ->firstOrFail();

        if (! $trek->isTrek()) {
            return redirect()->route('tours.show', ['slug' => $trek->slug], 301);
        }

        return view('treks.show', [
            'trek' => $trek,
        ]);
    }
}
