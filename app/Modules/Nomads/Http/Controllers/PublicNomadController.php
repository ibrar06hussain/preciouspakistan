<?php

namespace App\Modules\Nomads\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cms\Services\PageRendererService;
use App\Modules\Nomads\Models\NomadLocation;
use App\Modules\Tours\Models\Tour;
use Illuminate\View\View;

class PublicNomadController extends Controller
{
    public function index(PageRendererService $renderer): View
    {
        $locations = NomadLocation::query()
            ->where('status', NomadLocation::STATUS_ACTIVE)
            ->with([
                'destination.region',
                'facilities' => fn ($q) => $q->where('is_active', true)->with(['rates' => fn ($rq) => $rq->where('is_active', true)->orderBy('valid_from')]),
            ])
            ->orderBy('name')
            ->get();

        $nomadTours = Tour::query()
            ->where('status', Tour::STATUS_PUBLISHED)
            ->where('supports_nomad_addon', true)
            ->orderByDesc('is_featured')
            ->get();

        $viewData = [
            'locations' => $locations,
            'nomadTours' => $nomadTours,
        ];

        $cms = $renderer->resolvePublishedBySlug('digital-nomads');
        if ($cms !== null) {
            return view('cms.page', [
                'page' => $cms['page'],
                'version' => $cms['version'],
                'isPreview' => false,
                'liveCatalogPartial' => 'cms.partials.catalog.nomads_catalog',
                'liveCatalogData' => $viewData,
            ]);
        }

        return view('nomads.index', $viewData);
    }
}
