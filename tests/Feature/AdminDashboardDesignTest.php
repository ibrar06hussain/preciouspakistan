<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\DashboardAnalyticsService;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoicePayment;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Fleet\Models\VehicleBooking;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Rbac\Support\RbacCatalog;
use App\Modules\Tours\Models\Tour;
use App\Shared\Support\DisplayTimezone;
use Carbon\CarbonImmutable;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SampleFleetSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardDesignTest extends TestCase
{
    use RefreshDatabase;

    private function makeSuperAdmin(): User
    {
        $user = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'dash-design-admin@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(RbacCatalog::ROLE_SUPER_ADMIN);

        return $user;
    }

    private function makeSampleTour(): Tour
    {
        return Tour::query()->create([
            'code' => 'PP-DSH-'.random_int(100, 999),
            'title' => 'Hunza Valley Panorama',
            'slug' => 'hunza-valley-panorama-'.random_int(100, 999),
            'summary' => 'Scenic Hunza expedition.',
            'category' => 'sightseeing',
            'tour_categories' => ['sightseeing'],
            'difficulty' => 'easy',
            'duration_days' => 5,
            'duration_nights' => 4,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 85000,
            'base_price_usd' => 310,
            'min_group_size' => 2,
            'max_group_size' => 10,
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function test_period_buckets_and_invalid_period_fallback(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = $this->makeSuperAdmin();
        $service = app(DashboardAnalyticsService::class);

        $this->assertSame(7, $service->forStaff($admin, '7d')['bucket_count']);
        $this->assertSame(30, $service->forStaff($admin, '30d')['bucket_count']);
        $this->assertSame(6, $service->forStaff($admin, '6m')['bucket_count']);
        $this->assertSame(12, $service->forStaff($admin, '12m')['bucket_count']);

        $fallback = $service->forStaff($admin, 'not-a-valid-period');
        $this->assertSame('30d', $fallback['period']);
        $this->assertSame(30, $fallback['bucket_count']);
    }

    public function test_kpi_deltas_and_null_when_previous_is_zero(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = $this->makeSuperAdmin();
        $tour = $this->makeSampleTour();
        $service = app(DashboardAnalyticsService::class);

        // Zero previous inquiries, 2 current -> delta_percent is null.
        $nowUtc = CarbonImmutable::now('UTC');
        for ($i = 1; $i <= 2; $i++) {
            Booking::query()->create([
                'booking_reference' => 'PP-CUR-'.$i,
                'tour_id' => $tour->id,
                'customer_name' => 'Current Guest '.$i,
                'customer_email' => "cur{$i}@example.com",
                'start_date' => now()->addDays(10)->toDateString(),
                'end_date' => now()->addDays(14)->toDateString(),
                'guests_count' => 2,
                'currency' => 'PKR',
                'booking_status' => Booking::STATUS_CONFIRMED,
                'payment_status' => Booking::PAYMENT_PAID,
                'subtotal' => 100000,
                'total_amount' => 100000,
                'pricing_snapshot' => ['source' => 'test'],
                'created_at' => $nowUtc->subDays(2),
            ]);
        }

        $firstRun = $service->forStaff($admin, '30d');
        $this->assertSame(2, $firstRun['kpis']['bookings']['value']);
        $this->assertSame(0, $firstRun['kpis']['bookings']['previous']);
        $this->assertNull($firstRun['kpis']['bookings']['delta_percent']);

        // Add 4 bookings in previous 30-day window -> delta = ((2 - 4) / 4) * 100 = -50.0%
        $prevDate = CarbonImmutable::now(DisplayTimezone::timezone())->subDays(40)->utc();
        for ($i = 1; $i <= 4; $i++) {
            $b = Booking::query()->create([
                'booking_reference' => 'PP-PRV-'.$i,
                'tour_id' => $tour->id,
                'customer_name' => 'Prev Guest '.$i,
                'customer_email' => "prev{$i}@example.com",
                'start_date' => now()->subDays(30)->toDateString(),
                'end_date' => now()->subDays(26)->toDateString(),
                'guests_count' => 2,
                'currency' => 'PKR',
                'booking_status' => Booking::STATUS_CONFIRMED,
                'payment_status' => Booking::PAYMENT_PAID,
                'subtotal' => 100000,
                'total_amount' => 100000,
                'pricing_snapshot' => ['source' => 'test'],
            ]);
            $b->forceFill(['created_at' => $prevDate, 'updated_at' => $prevDate])->save();
        }

        $secondRun = $service->forStaff($admin, '30d');
        $this->assertSame(2, $secondRun['kpis']['bookings']['value']);
        $this->assertSame(4, $secondRun['kpis']['bookings']['previous']);
        $this->assertSame(-50.0, $secondRun['kpis']['bookings']['delta_percent']);
    }

    public function test_pkr_and_usd_invoice_payments_aggregate_into_revenue_kpi_and_chart(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = $this->makeSuperAdmin();
        $tour = $this->makeSampleTour();

        $booking = Booking::query()->create([
            'booking_reference' => 'PP-REV-100',
            'tour_id' => $tour->id,
            'customer_name' => 'Revenue Guest',
            'customer_email' => 'rev@example.com',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(9)->toDateString(),
            'guests_count' => 2,
            'currency' => 'PKR',
            'booking_status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'subtotal' => 150000,
            'total_amount' => 150000,
            'pricing_snapshot' => ['source' => 'test'],
        ]);

        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-2026-REV1',
            'verification_token' => 'tok-rev-100',
            'invoice_type' => Invoice::TYPE_FINAL,
            'booking_id' => $booking->id,
            'currency' => 'PKR',
            'customer_name' => 'Revenue Guest',
            'customer_email' => 'rev@example.com',
            'subtotal' => 150000,
            'total_amount' => 150000,
            'amount_paid' => 150000,
            'balance_due' => 0,
            'status' => Invoice::STATUS_PAID,
            'issued_at' => now(),
        ]);

        InvoicePayment::query()->create([
            'receipt_number' => 'RCP-PKR-1',
            'invoice_id' => $invoice->id,
            'payment_method' => 'bank_transfer',
            'currency' => 'PKR',
            'amount' => 150000,
            'paid_at' => now()->subDay(),
        ]);

        InvoicePayment::query()->create([
            'receipt_number' => 'RCP-USD-1',
            'invoice_id' => $invoice->id,
            'payment_method' => 'bank_transfer',
            'currency' => 'USD',
            'amount' => 425.50,
            'paid_at' => now()->subHours(6),
        ]);

        $data = app(DashboardAnalyticsService::class)->forStaff($admin, '7d');

        $this->assertEquals(150000.0, $data['kpis']['revenue']['value']);
        $this->assertSame('PKR 150,000', $data['kpis']['revenue']['display_value']);
        $this->assertEquals(425.50, $data['kpis']['revenue']['usd_value']);
        $this->assertEquals(150000.0, $data['charts']['revenue']['primary_sum']);
        $this->assertEquals(425.50, $data['charts']['revenue']['secondary_sum']);
    }

    public function test_upcoming_departures_include_next_14_days_and_exclude_far_or_cancelled(): void
    {
        $this->seed([RbacSeeder::class, SampleFleetSeeder::class]);
        $admin = $this->makeSuperAdmin();
        $tour = $this->makeSampleTour();
        $vehicle = Vehicle::query()->firstOrFail();

        Booking::query()->create([
            'booking_reference' => 'PP-UP-5D',
            'tour_id' => $tour->id,
            'customer_name' => 'Near Tour Traveler',
            'customer_email' => 'near@example.com',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(9)->toDateString(),
            'guests_count' => 2,
            'currency' => 'PKR',
            'booking_status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'subtotal' => 85000,
            'total_amount' => 85000,
            'pricing_snapshot' => ['source' => 'test'],
        ]);

        Booking::query()->create([
            'booking_reference' => 'PP-UP-20D',
            'tour_id' => $tour->id,
            'customer_name' => 'Far Future Traveler',
            'customer_email' => 'far@example.com',
            'start_date' => now()->addDays(20)->toDateString(),
            'end_date' => now()->addDays(24)->toDateString(),
            'guests_count' => 2,
            'currency' => 'PKR',
            'booking_status' => Booking::STATUS_CONFIRMED,
            'payment_status' => Booking::PAYMENT_PAID,
            'subtotal' => 85000,
            'total_amount' => 85000,
            'pricing_snapshot' => ['source' => 'test'],
        ]);

        Booking::query()->create([
            'booking_reference' => 'PP-UP-CAN',
            'tour_id' => $tour->id,
            'customer_name' => 'Cancelled Traveler',
            'customer_email' => 'can@example.com',
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'guests_count' => 2,
            'currency' => 'PKR',
            'booking_status' => Booking::STATUS_CANCELLED,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'subtotal' => 85000,
            'total_amount' => 85000,
            'pricing_snapshot' => ['source' => 'test'],
        ]);

        VehicleBooking::query()->create([
            'booking_reference' => 'PP-UP-CAR',
            'vehicle_id' => $vehicle->id,
            'customer_name' => 'Near Car Guest',
            'customer_email' => 'car@example.com',
            'customer_phone' => '+923001112233',
            'pickup_city' => 'Islamabad',
            'pickup_date' => now()->addDays(4)->toDateString(),
            'dropoff_date' => now()->addDays(6)->toDateString(),
            'days_count' => 3,
            'passengers' => 4,
            'fuel_mode' => 'with_fuel',
            'currency' => 'PKR',
            'daily_rate_pkr' => 18000,
            'estimated_total_pkr' => 54000,
            'daily_rate_usd' => 65,
            'estimated_total_usd' => 195,
            'status' => VehicleBooking::STATUS_CONFIRMED,
        ]);

        $upcomingNames = collect(app(DashboardAnalyticsService::class)->forStaff($admin, '30d')['upcoming'])
            ->pluck('customer_name')
            ->all();

        $this->assertContains('Near Tour Traveler', $upcomingNames);
        $this->assertContains('Near Car Guest', $upcomingNames);
        $this->assertNotContains('Far Future Traveler', $upcomingNames);
        $this->assertNotContains('Cancelled Traveler', $upcomingNames);
    }

    public function test_dashboard_metrics_respect_staff_permissions(): void
    {
        $this->seed(RbacSeeder::class);

        $role = Role::query()->create(['name' => 'inquiry_viewer_only', 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::findByName('inquiries.view', 'web'));

        $staff = User::query()->create([
            'name' => 'Inquiry Staff',
            'email' => 'inq-staff@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $staff->assignRole($role);

        $data = app(DashboardAnalyticsService::class)->forStaff($staff, '30d');

        $this->assertSame(['inquiries'], array_keys($data['kpis']));
        $this->assertArrayNotHasKey('bookings', $data['charts']);
        $this->assertArrayNotHasKey('revenue', $data['charts']);
    }

    public function test_livewire_period_switcher_refresh_and_http_render_with_vite_theme(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = $this->makeSuperAdmin();
        $this->actingAs($admin);

        $panel = Filament::getPanel('admin');
        Filament::setCurrentPanel($panel);

        $this->assertSame('resources/css/filament/admin/theme.css', $panel->getViteTheme());
        $manifest = json_decode((string) file_get_contents(public_path('build/manifest.json')), true);
        $this->assertArrayHasKey('resources/css/filament/admin/theme.css', $manifest ?? []);

        Livewire::test(Dashboard::class)
            ->assertSet('period', '30d')
            ->call('setPeriod', '7d')
            ->assertSet('period', '7d')
            ->call('setPeriod', 'bogus')
            ->assertSet('period', '7d')
            ->call('refreshDashboard')
            ->assertNotSet('refreshedAt', null);

        $response = $this->get('/admin');
        $response->assertOk();
        $response->assertSee('Good ');
        $response->assertSee('7 Days');
        $response->assertSee('30 Days');
        $response->assertSee('6 Months');
        $response->assertSee('12 Months');
        $response->assertSee('Refresh');
        $response->assertSee('+ New Tour');
        $response->assertSee('View Live Site');
        $response->assertSee('Upcoming Departures');
        $response->assertSee('Action Queue');
    }
}
