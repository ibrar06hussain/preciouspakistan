<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Finance\Mail\BookingInvoiceMail;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\BookingInvoiceDispatchService;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Fleet\Models\VehicleBooking;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Tours\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BookingInvoiceEmailDispatchTest extends TestCase
{
    use RefreshDatabase;

    private function makeSuperAdmin(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        foreach (['invoices.create', 'invoices.issue', 'invoices.void', 'bookings.update'] as $perm) {
            $p = Permission::query()->firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $role->givePermissionTo($p);
        }
        $user = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin-dispatch@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_booking_save_issues_revised_invoice_and_emails_pdf(): void
    {
        Mail::fake();
        $admin = $this->makeSuperAdmin();

        $tour = Tour::query()->create([
            'code' => 'TRK-INV-01',
            'title' => 'Rakaposhi Base Camp Trek',
            'slug' => 'rakaposhi-base-camp-trek-inv',
            'category' => 'trekking',
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
            'duration_days' => 6,
            'duration_nights' => 5,
            'min_guests' => 2,
            'max_guests' => 12,
            'booking_lead_days' => 2,
            'booking_window_days' => 365,
            'difficulty' => 'moderate',
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_usd' => 950,
        ]);

        $booking = Booking::query()->create([
            'booking_reference' => 'PP-TREK-1001',
            'idempotency_key' => (string) Str::uuid(),
            'tour_id' => $tour->id,
            'customer_name' => 'Zainab Ali',
            'customer_email' => 'zainab@example.com',
            'customer_phone' => '+92 300 9998887',
            'start_date' => now()->addDays(15)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'guests_count' => 2,
            'currency' => 'USD',
            'booking_status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'subtotal' => '1900.00',
            'discount_amount' => '100.00',
            'tax_rate_percent' => '0.000',
            'tax_amount' => '0.00',
            'total_amount' => '1800.00',
            'pricing_snapshot' => ['source' => 'test', 'total_amount' => '1800.00'],
        ]);

        $dispatcher = app(BookingInvoiceDispatchService::class);
        $first = $dispatcher->issueAndEmailForBooking($admin, $booking);

        $this->assertTrue($first['emailed']);
        $this->assertSame(Invoice::STATUS_ISSUED, $first['invoice']->status);
        $this->assertNotNull($first['invoice']->invoice_number);

        Mail::assertSent(BookingInvoiceMail::class, function (BookingInvoiceMail $mail): bool {
            return $mail->hasTo('zainab@example.com')
                && $mail->bookingKind === 'Trek Booking'
                && count($mail->attachments()) === 1;
        });

        // Edit booking total & re-dispatch -> should void first invoice and link revision
        $booking->update([
            'guests_count' => 3,
            'subtotal' => '2850.00',
            'total_amount' => '2750.00',
        ]);

        $second = $dispatcher->issueAndEmailForBooking($admin, $booking->fresh());

        $this->assertTrue($second['emailed']);
        $this->assertSame($first['invoice']->id, $second['invoice']->revision_of_invoice_id);
        $this->assertSame(Invoice::STATUS_VOID, $first['invoice']->fresh()->status);
        $this->assertSame('2750.00', (string) $second['invoice']->total_amount);
    }

    public function test_vehicle_booking_save_issues_invoice_and_emails_pdf(): void
    {
        Mail::fake();
        $admin = $this->makeSuperAdmin();

        $vehicle = Vehicle::query()->create([
            'code' => 'FLT-INV-01',
            'name' => 'Toyota Prado 4x4',
            'slug' => 'toyota-prado-4x4-inv',
            'vehicle_type' => 'suv_4x4',
            'make' => 'Toyota',
            'model' => 'Prado',
            'passenger_capacity' => 6,
            'luggage_capacity' => 4,
            'transmission' => 'automatic',
            'drivetrain' => '4x4',
            'fuel_type' => 'diesel',
            'has_ac' => true,
            'driver_always_included' => true,
            'status' => Vehicle::STATUS_ACTIVE,
        ]);

        $vehicleBooking = VehicleBooking::query()->create([
            'booking_reference' => 'FLT-20261205-TEST',
            'vehicle_id' => $vehicle->id,
            'customer_name' => 'Bilal Raza',
            'customer_email' => 'bilal@example.com',
            'customer_phone' => '+92 321 5556667',
            'pickup_city' => 'Islamabad',
            'pickup_date' => now()->addDays(5)->toDateString(),
            'dropoff_date' => now()->addDays(8)->toDateString(),
            'days_count' => 4,
            'passengers' => 4,
            'fuel_mode' => 'with_fuel',
            'currency' => 'PKR',
            'daily_rate_pkr' => '25000.00',
            'estimated_total_pkr' => '100000.00',
            'status' => VehicleBooking::STATUS_CONFIRMED,
        ]);

        $result = app(BookingInvoiceDispatchService::class)->issueAndEmailForVehicleBooking($admin, $vehicleBooking);

        $this->assertTrue($result['emailed']);
        $this->assertSame($vehicleBooking->id, $result['invoice']->vehicle_booking_id);
        $this->assertSame('100000.00', (string) $result['invoice']->total_amount);

        Mail::assertSent(BookingInvoiceMail::class, function (BookingInvoiceMail $mail): bool {
            return $mail->hasTo('bilal@example.com')
                && $mail->bookingKind === 'Vehicle Booking'
                && count($mail->attachments()) === 1
                && str_contains($mail->render(), 'Islamabad');
        });
    }
}
