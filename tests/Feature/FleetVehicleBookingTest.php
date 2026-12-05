<?php

namespace Tests\Feature;

use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Fleet\Models\VehicleBooking;
use App\Modules\Fleet\Models\VehicleSeasonalRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FleetVehicleBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_fleet_page_shows_vehicle_specs_and_book_now_and_submits_booking(): void
    {
        $vehicle = Vehicle::query()->create([
            'code' => 'FLT-PRADO-TEST',
            'name' => 'Toyota Land Cruiser Prado 4x4',
            'slug' => 'toyota-land-cruiser-prado-4x4',
            'vehicle_type' => 'suv_4x4',
            'make' => 'Toyota',
            'model' => 'Prado TX',
            'model_year' => 2022,
            'passenger_capacity' => 6,
            'luggage_capacity' => 5,
            'transmission' => 'automatic',
            'drivetrain' => '4x4',
            'fuel_type' => 'diesel',
            'has_ac' => true,
            'driver_always_included' => true,
            'status' => Vehicle::STATUS_ACTIVE,
            'summary' => 'Mountain-ready 4x4 SUV with company driver included.',
        ]);

        VehicleSeasonalRate::query()->create([
            'vehicle_id' => $vehicle->id,
            'rate_name' => 'Standard Yearly',
            'rate_tier' => VehicleSeasonalRate::TIER_STANDARD_YEARLY,
            'valid_from' => now()->subDays(5)->toDateString(),
            'valid_to' => now()->addYear()->toDateString(),
            'priority' => 10,
            'with_fuel_rate_pkr' => 25000,
            'without_fuel_rate_pkr' => 16000,
            'with_fuel_rate_usd' => 90,
            'without_fuel_rate_usd' => 60,
            'is_active' => true,
        ]);

        $this->get('/fleet')
            ->assertOk()
            ->assertSee('Toyota Land Cruiser Prado 4x4')
            ->assertSee('6 Persons')
            ->assertSee('Automatic')
            ->assertSee('4x4 / 4WD')
            ->assertSee('Book Now')
            ->assertDontSee('Pair With a Tour');

        $this->get('/fleet/'.$vehicle->slug.'/book')
            ->assertOk()
            ->assertSee('Book Toyota Land Cruiser Prado 4x4');

        $pickup = now()->addDays(3)->toDateString();
        $dropoff = now()->addDays(5)->toDateString();

        $response = $this->post('/fleet/'.$vehicle->slug.'/book', [
            'customer_name' => 'Ahsan Khan',
            'customer_email' => 'ahsan@example.com',
            'customer_phone' => '+92 300 1234567',
            'pickup_city' => 'Islamabad',
            'route_notes' => 'Islamabad to Hunza',
            'pickup_date' => $pickup,
            'dropoff_date' => $dropoff,
            'passengers' => 4,
            'fuel_mode' => 'with_fuel',
            'currency' => 'PKR',
        ]);

        $booking = VehicleBooking::query()->first();
        $this->assertNotNull($booking);
        $this->assertSame(3, $booking->days_count);
        $this->assertSame('75000.00', (string) $booking->estimated_total_pkr);

        $response->assertRedirect(route('fleet.book.confirmation', ['reference' => $booking->booking_reference]));

        $this->get(route('fleet.book.confirmation', ['reference' => $booking->booking_reference]))
            ->assertOk()
            ->assertSee($booking->booking_reference)
            ->assertSee('Ahsan Khan')
            ->assertSee('Toyota Land Cruiser Prado 4x4');
    }
}
