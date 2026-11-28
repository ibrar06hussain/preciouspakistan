<?php

namespace Tests\Feature;

use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\CentralPricingService;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Hotels\Models\Hotel;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Models\TourPackageTier;
use App\Modules\Tours\Services\TourCatalogService;
use Database\Seeders\PakistanDestinationsSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SampleHotelsSeeder;
use Database\Seeders\SampleToursSeeder;
use Database\Seeders\SampleTourTiersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TourTierPackagesAndDayHotelsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RbacSeeder::class,
            PakistanDestinationsSeeder::class,
            SampleToursSeeder::class,
            SampleHotelsSeeder::class,
            SampleTourTiersSeeder::class,
        ]);
    }

    public function test_tour_page_displays_three_tiers_expandable_days_and_per_day_hotels(): void
    {
        $tour = Tour::query()->where('slug', 'hunza-attabad-passu-scenic-expedition')->firstOrFail();

        $response = $this->get(route('tours.show', ['slug' => $tour->slug]));

        $response->assertOk();
        $response->assertSee('Deluxe');
        $response->assertSee('Luxury');
        $response->assertSee('Premium');
        $response->assertSee('Day-by-Day Itinerary');
        $response->assertSee('Package Price Calculator');
        $response->assertSee('Gilgit Riverfront Inn (Sample)');
        $response->assertSee('Hunza Heritage Terrace Retreat (Sample)');
        $response->assertSee('By Air (Flight)');
    }

    public function test_central_pricing_calculates_tier_twin_sharing_extra_rooms_and_flight_supplement(): void
    {
        $tour = Tour::query()->where('slug', 'hunza-attabad-passu-scenic-expedition')->firstOrFail();
        $pricing = app(CentralPricingService::class);

        // 3 travelers -> twin-sharing default is ceil(3/2) = 2 rooms. Requesting 3 rooms adds 1 extra room.
        // Luxury PKR: 178,000 * 3 = 534,000 + 1 extra room (34,000) + 3 * flight (42,000 = 126,000) = 694,000.00
        $quote = $pricing->createQuote($tour, [
            'start_date' => now()->addDays(20)->toDateString(),
            'guests_count' => 3,
            'rooms_count' => 3,
            'currency' => 'PKR',
            'package_tier' => TourPackageTier::TIER_LUXURY,
            'travel_mode' => 'by_air',
            'departure_city' => 'Lahore',
        ]);

        $this->assertSame('luxury', $quote->package_tier);
        $this->assertSame(3, $quote->rooms_count);
        $this->assertSame('by_air', $quote->travel_mode);
        $this->assertSame('Lahore', $quote->departure_city);
        $this->assertSame('694000.00', $quote->total_amount);

        // USD calculation without extra rooms & by_road: 2 * 820.00 = 1640.00
        $usdQuote = $pricing->createQuote($tour, [
            'start_date' => now()->addDays(20)->toDateString(),
            'guests_count' => 2,
            'rooms_count' => 1,
            'currency' => 'USD',
            'package_tier' => TourPackageTier::TIER_PREMIUM,
            'travel_mode' => 'by_road',
        ]);

        $this->assertSame('1640.00', $usdQuote->total_amount);
    }

    public function test_booking_submission_persists_selected_tier_rooms_travel_mode_and_departure_city(): void
    {
        $tour = Tour::query()->where('slug', 'hunza-attabad-passu-scenic-expedition')->firstOrFail();

        $response = $this->post(route('bookings.store', ['slug' => $tour->slug]), [
            'start_date' => now()->addDays(25)->toDateString(),
            'guests_count' => 2,
            'rooms_count' => 2,
            'currency' => 'PKR',
            'package_tier' => 'deluxe',
            'travel_mode' => 'by_air',
            'departure_city' => 'Islamabad',
            'customer_name' => 'Ibrar Ahmed',
            'customer_email' => 'ibrar@example.com',
            'customer_phone' => '+923001234567',
        ]);

        $response->assertRedirect();
        $booking = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame('deluxe', $booking->package_tier);
        $this->assertSame(2, $booking->rooms_count);
        $this->assertSame('by_air', $booking->travel_mode);
        $this->assertSame('Islamabad', $booking->departure_city);
        // 2 * 135,000 + 1 extra room (22,000) + 2 * 42,000 = 376,000.00
        $this->assertSame('376000.00', $booking->total_amount);
    }

    public function test_catalog_service_supports_different_hotels_per_day_and_tier(): void
    {
        $destId = Destination::query()->where('slug', 'hunza')->value('id');
        $hotelA = Hotel::query()->where('slug', 'gilgit-riverfront-inn-sample')->firstOrFail();
        $hotelB = Hotel::query()->where('slug', 'karakoram-view-lodge-hunza-sample')->firstOrFail();

        $tour = app(TourCatalogService::class)->saveTour(null, null, [
            'title' => 'Multi Hotel Per Day Test Tour',
            'slug' => 'multi-hotel-per-day-test-tour',
            'duration_days' => 2,
            'duration_nights' => 1,
            'min_guests' => 2,
            'max_guests' => 6,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => '95000.00',
            'destination_ids' => [$destId],
            'package_tiers' => [
                ['tier_key' => 'deluxe', 'label' => 'Deluxe', 'price_per_person_pkr' => '95000'],
                ['tier_key' => 'luxury', 'label' => 'Luxury', 'price_per_person_pkr' => '125000'],
                ['tier_key' => 'premium', 'label' => 'Premium', 'price_per_person_pkr' => '160000'],
            ],
            'itinerary_days' => [
                [
                    'day_number' => 1,
                    'title' => 'Day 1 Arrival',
                    'day_hotels' => [
                        ['tier_key' => 'deluxe', 'hotel_id' => $hotelA->id, 'is_primary' => true],
                    ],
                ],
                [
                    'day_number' => 2,
                    'title' => 'Day 2 Valley Stay',
                    'day_hotels' => [
                        ['tier_key' => 'deluxe', 'hotel_id' => $hotelB->id, 'is_primary' => true],
                    ],
                ],
            ],
        ]);

        $this->assertCount(3, $tour->packageTiers);
        $this->assertSame($hotelA->id, $tour->itineraryDays[0]->dayHotels->first()->hotel_id);
        $this->assertSame($hotelB->id, $tour->itineraryDays[1]->dayHotels->first()->hotel_id);
    }
}
