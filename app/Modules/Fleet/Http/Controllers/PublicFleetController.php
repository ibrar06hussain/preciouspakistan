<?php

namespace App\Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Fleet\Services\VehicleAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicFleetController extends Controller
{
    public function index(Request $request, VehicleAvailabilityService $availability): View
    {
        $passengers = $request->filled('passengers') ? max(1, $request->integer('passengers')) : null;
        $routeTag = $request->string('route')->trim()->toString() ?: null;
        $fuelMode = $request->string('fuel_mode')->trim()->toString() ?: null;
        $startDate = $request->string('start_date')->trim()->toString() ?: null;

        $query = Vehicle::query()
            ->where('status', Vehicle::STATUS_ACTIVE)
            ->with(['seasonalRates' => fn ($q) => $q->where('is_active', true)->orderBy('valid_from')])
            ->orderBy('passenger_capacity')
            ->orderBy('name');

        if ($passengers !== null) {
            $query->where('passenger_capacity', '>=', $passengers);
        }

        $vehicles = $query->get();

        if ($routeTag !== null) {
            $vehicles = $vehicles->filter(function (Vehicle $v) use ($routeTag): bool {
                $tags = is_array($v->routing_suitability) ? $v->routing_suitability : [];

                return $tags === [] || in_array($routeTag, $tags, true);
            })->values();
        }

        if ($startDate !== null) {
            try {
                $parsed = CarbonImmutable::parse($startDate)->startOfDay();
                $vehicles = $vehicles->filter(
                    fn (Vehicle $v): bool => $availability->isAvailable($v, $parsed, $parsed)
                )->values();
            } catch (\Throwable) {
                // Ignore invalid query date string gracefully.
            }
        }

        return view('fleet.index', [
            'vehicles' => $vehicles,
            'filters' => [
                'passengers' => $passengers,
                'route' => $routeTag,
                'fuel_mode' => $fuelMode,
                'start_date' => $startDate,
            ],
        ]);
    }
}
