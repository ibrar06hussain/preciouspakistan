<?php

namespace App\Modules\Fleet\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Cms\Services\PageRendererService;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Fleet\Models\VehicleBooking;
use App\Modules\Fleet\Services\VehicleAvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicFleetController extends Controller
{
    public function index(Request $request, VehicleAvailabilityService $availability, PageRendererService $renderer): View
    {
        $passengers = $request->filled('passengers') ? max(1, $request->integer('passengers')) : null;
        $routeTag = $request->string('route')->trim()->toString() ?: null;
        $fuelMode = $request->string('fuel_mode')->trim()->toString() ?: null;
        $transmission = $request->string('transmission')->lower()->trim()->toString() ?: null;
        $drivetrain = $request->string('drivetrain')->lower()->trim()->toString() ?: null;
        $startDate = $request->string('start_date')->trim()->toString() ?: null;

        $query = Vehicle::query()
            ->where('status', Vehicle::STATUS_ACTIVE)
            ->with(['seasonalRates' => fn ($q) => $q->where('is_active', true)->orderBy('valid_from')])
            ->orderBy('passenger_capacity')
            ->orderBy('name');

        if ($passengers !== null) {
            $query->where('passenger_capacity', '>=', $passengers);
        }

        if (in_array($transmission, ['automatic', 'manual'], true)) {
            $query->where('transmission', $transmission);
        }

        if (array_key_exists((string) $drivetrain, Vehicle::DRIVETRAINS)) {
            $query->where('drivetrain', $drivetrain);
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

        $viewData = [
            'vehicles' => $vehicles,
            'filters' => [
                'passengers' => $passengers,
                'route' => $routeTag,
                'fuel_mode' => $fuelMode,
                'transmission' => $transmission,
                'drivetrain' => $drivetrain,
                'start_date' => $startDate,
            ],
        ];

        $cms = $renderer->resolvePublishedBySlug('fleet');
        if ($cms !== null) {
            return view('cms.page', [
                'page' => $cms['page'],
                'version' => $cms['version'],
                'isPreview' => false,
                'liveCatalogPartial' => 'cms.partials.catalog.fleet_catalog',
                'liveCatalogData' => $viewData,
            ]);
        }

        return view('fleet.index', $viewData);
    }

    public function createBooking(string $slug, Request $request): View
    {
        $vehicle = Vehicle::query()
            ->where('slug', strtolower(trim($slug)))
            ->where('status', Vehicle::STATUS_ACTIVE)
            ->with(['seasonalRates' => fn ($q) => $q->where('is_active', true)->orderBy('priority')->orderBy('valid_from')])
            ->firstOrFail();

        $rate = $vehicle->seasonalRates->first();
        $defaultPickup = $request->string('start_date')->trim()->toString() ?: now()->addDays(2)->toDateString();
        $defaultDropoff = $request->string('end_date')->trim()->toString() ?: CarbonImmutable::parse($defaultPickup)->addDays(3)->toDateString();
        $defaultFuelMode = in_array($request->string('fuel_mode')->toString(), ['with_fuel', 'without_fuel'], true)
            ? $request->string('fuel_mode')->toString()
            : 'with_fuel';
        $defaultPassengers = $request->filled('passengers')
            ? max(1, min($vehicle->passenger_capacity, $request->integer('passengers')))
            : min(4, $vehicle->passenger_capacity);

        return view('fleet.book', [
            'vehicle' => $vehicle,
            'rate' => $rate,
            'defaults' => [
                'pickup_date' => $defaultPickup,
                'dropoff_date' => $defaultDropoff,
                'fuel_mode' => $defaultFuelMode,
                'passengers' => $defaultPassengers,
            ],
        ]);
    }

    public function storeBooking(string $slug, Request $request): RedirectResponse
    {
        $vehicle = Vehicle::query()
            ->where('slug', strtolower(trim($slug)))
            ->where('status', Vehicle::STATUS_ACTIVE)
            ->with(['seasonalRates' => fn ($q) => $q->where('is_active', true)->orderBy('priority')->orderBy('valid_from')])
            ->firstOrFail();

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:160'],
            'customer_email' => ['required', 'email', 'max:191'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'pickup_city' => ['required', 'string', 'max:120'],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'dropoff_date' => ['required', 'date', 'after_or_equal:pickup_date'],
            'passengers' => ['required', 'integer', 'min:1', 'max:'.$vehicle->passenger_capacity],
            'fuel_mode' => ['required', 'in:with_fuel,without_fuel'],
            'currency' => ['required', 'in:PKR,USD'],
            'route_notes' => ['nullable', 'string', 'max:255'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ]);

        $pickup = CarbonImmutable::parse($validated['pickup_date'])->startOfDay();
        $dropoff = CarbonImmutable::parse($validated['dropoff_date'])->startOfDay();
        $daysCount = max(1, (int) $pickup->diffInDays($dropoff) + 1);

        $rate = $vehicle->seasonalRates->first();
        $fuelMode = $validated['fuel_mode'];

        $dailyPkr = $rate
            ? ($fuelMode === 'with_fuel' ? $rate->with_fuel_rate_pkr : $rate->without_fuel_rate_pkr)
            : null;
        $dailyUsd = $rate
            ? ($fuelMode === 'with_fuel' ? $rate->with_fuel_rate_usd : $rate->without_fuel_rate_usd)
            : null;

        $totalPkr = $dailyPkr !== null ? round((float) $dailyPkr * $daysCount, 2) : null;
        $totalUsd = $dailyUsd !== null ? round((float) $dailyUsd * $daysCount, 2) : null;

        $reference = 'FLT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        while (VehicleBooking::query()->where('booking_reference', $reference)->exists()) {
            $reference = 'FLT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
        }

        $booking = VehicleBooking::query()->create([
            'booking_reference' => $reference,
            'vehicle_id' => $vehicle->id,
            'user_id' => auth()->id(),
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'customer_phone' => $validated['customer_phone'],
            'pickup_city' => $validated['pickup_city'],
            'route_notes' => $validated['route_notes'] ?? null,
            'pickup_date' => $pickup->toDateString(),
            'dropoff_date' => $dropoff->toDateString(),
            'days_count' => $daysCount,
            'passengers' => (int) $validated['passengers'],
            'fuel_mode' => $fuelMode,
            'currency' => $validated['currency'],
            'daily_rate_pkr' => $dailyPkr,
            'estimated_total_pkr' => $totalPkr,
            'daily_rate_usd' => $dailyUsd,
            'estimated_total_usd' => $totalUsd,
            'status' => VehicleBooking::STATUS_PENDING,
            'special_requests' => $validated['special_requests'] ?? null,
        ]);

        return redirect()->route('fleet.book.confirmation', ['reference' => $booking->booking_reference]);
    }

    public function confirmation(string $reference): View
    {
        $booking = VehicleBooking::query()
            ->where('booking_reference', strtoupper(trim($reference)))
            ->with('vehicle')
            ->firstOrFail();

        return view('fleet.confirmation', [
            'booking' => $booking,
        ]);
    }
}
