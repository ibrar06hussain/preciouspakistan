<?php

namespace App\Modules\Booking\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingWorkflowService;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Nomads\Models\NomadFacility;
use App\Modules\Tours\Models\Tour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;

final class PublicBookingController extends Controller
{
    public function __construct(
        private readonly BookingWorkflowService $workflow,
    ) {}

    public function create(Request $request, string $slug): View
    {
        $tour = Tour::query()
            ->where('slug', $slug)
            ->where('status', Tour::STATUS_PUBLISHED)
            ->with([
                'destinations',
                'packageTiers' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'itineraryDays.dayHotels' => fn ($q) => $q->with(['hotel', 'roomType']),
                'stays.stayHotels.hotel.roomTypes',
                'openDepartures',
            ])
            ->firstOrFail();

        $vehicles = Vehicle::query()->where('status', Vehicle::STATUS_ACTIVE)->orderBy('passenger_capacity')->get();
        $destIds = $tour->destinations->pluck('id')->all();
        $nomadFacilities = $tour->supports_nomad_addon
            ? NomadFacility::query()
                ->where('is_active', true)
                ->whereHas('location', fn ($q) => $q->where('status', 'active')->when($destIds !== [], fn ($sq) => $sq->whereIn('destination_id', $destIds)))
                ->with('location')
                ->get()
            : collect();

        $prefill = [
            'tier' => $request->string('tier')->lower()->trim()->toString() ?: ($tour->packageTiers->first()?->tier_key ?? ''),
            'start_date' => $request->string('start_date')->trim()->toString() ?: now()->addDays(max(7, $tour->booking_lead_days))->toDateString(),
            'guests' => $request->filled('guests') ? max($tour->min_guests, min($tour->max_guests, $request->integer('guests'))) : max(2, $tour->min_guests),
            'rooms' => $request->filled('rooms') ? max(1, $request->integer('rooms')) : null,
            'travel_mode' => in_array($request->string('travel_mode')->lower()->toString(), ['by_road', 'by_air'], true)
                ? $request->string('travel_mode')->lower()->toString()
                : 'by_road',
            'departure_city' => $request->string('departure_city')->trim()->toString() ?: ($tour->departure_cities[0] ?? ''),
            'currency' => in_array(strtoupper($request->string('currency')->toString()), ['PKR', 'USD'], true)
                ? strtoupper($request->string('currency')->toString())
                : 'PKR',
        ];

        return view('bookings.create', [
            'tour' => $tour,
            'vehicles' => $vehicles,
            'nomadFacilities' => $nomadFacilities,
            'prefill' => $prefill,
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $tour = Tour::query()->where('slug', $slug)->where('status', Tour::STATUS_PUBLISHED)->firstOrFail();

        $validated = $request->validate([
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'guests_count' => ['required', 'integer', 'min:1', 'max:50'],
            'rooms_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'currency' => ['required', 'in:PKR,USD'],
            'package_tier' => ['nullable', 'in:deluxe,luxury,premium'],
            'travel_mode' => ['nullable', 'in:by_road,by_air'],
            'departure_city' => ['nullable', 'string', 'max:80'],
            'departure_id' => ['nullable', 'integer'],
            'vehicle_id' => ['nullable', 'integer'],
            'fuel_mode' => ['nullable', 'in:with_fuel,without_fuel'],
            'customer_name' => ['required', 'string', 'max:160'],
            'customer_email' => ['required', 'email', 'max:160'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'customer_notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $pricingInput = [
            'start_date' => $validated['start_date'],
            'guests_count' => (int) $validated['guests_count'],
            'rooms_count' => isset($validated['rooms_count']) ? (int) $validated['rooms_count'] : null,
            'currency' => $validated['currency'],
            'package_tier' => $validated['package_tier'] ?? null,
            'travel_mode' => $validated['travel_mode'] ?? 'by_road',
            'departure_city' => $validated['departure_city'] ?? null,
            'departure_id' => $validated['departure_id'] ?? null,
        ];

        if (! empty($validated['vehicle_id'])) {
            $pricingInput['vehicle'] = [
                'vehicle_id' => (int) $validated['vehicle_id'],
                'fuel_mode' => $validated['fuel_mode'] ?? 'with_fuel',
            ];
        }

        try {
            $booking = $this->workflow->submitBookingRequest(
                tour: $tour,
                pricingInput: $pricingInput,
                customerInput: [
                    'customer_name' => $validated['customer_name'],
                    'customer_email' => $validated['customer_email'],
                    'customer_phone' => $validated['customer_phone'],
                    'customer_notes' => $validated['customer_notes'] ?? null,
                    'idempotency_key' => $validated['idempotency_key'] ?? null,
                ],
                customer: $request->user(),
            );
        } catch (InvalidArgumentException|RuntimeException $e) {
            return back()->withInput()->withErrors(['booking' => $e->getMessage()]);
        }

        return redirect()
            ->route('bookings.confirmation', ['reference' => $booking->booking_reference])
            ->with('status', "Booking request {$booking->booking_reference} submitted! Our Booking Officer will verify availability and follow up.");
    }

    public function confirmation(string $reference): View
    {
        $booking = Booking::query()
            ->where('booking_reference', $reference)
            ->with(['tour', 'items', 'hotelVerifications.requestedHotel'])
            ->firstOrFail();

        return view('bookings.confirmation', ['booking' => $booking]);
    }

    public function offlineItinerary(string $reference): View
    {
        $booking = Booking::query()
            ->where('booking_reference', $reference)
            ->with(['tour.itineraryDays', 'tour.stays.destination', 'items'])
            ->firstOrFail();

        return view('bookings.itinerary-offline', ['booking' => $booking]);
    }
}
