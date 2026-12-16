<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\BookingResource;
use App\Filament\Resources\CmsPageResource;
use App\Filament\Resources\HotelVerificationResource;
use App\Filament\Resources\InquiryResource;
use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\TourResource;
use App\Filament\Resources\VehicleBookingResource;
use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Communications\Models\Inquiry;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Fleet\Models\VehicleBooking;
use App\Modules\Hotels\Models\Hotel;
use App\Modules\Hotels\Models\HotelAvailabilityVerification;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Rbac\Support\RbacCatalog;
use App\Modules\Tours\Models\Tour;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\PakistanDestinationsSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SampleFleetSeeder;
use Filament\Facades\Filament;
use Filament\Support\Enums\Width;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminExperienceTest extends TestCase
{
    use RefreshDatabase;

    private function makeSuperAdmin(): User
    {
        $user = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'admin-ux-test@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(RbacCatalog::ROLE_SUPER_ADMIN);

        return $user;
    }

    public function test_admin_panel_uses_collapsible_sidebar_streamlined_groups_full_width_and_alerts(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = $this->makeSuperAdmin();
        $this->actingAs($admin);

        $panel = Filament::getPanel('admin');
        Filament::setCurrentPanel($panel);

        $this->assertTrue($panel->isSidebarCollapsibleOnDesktop());
        $this->assertSame(Width::Full, $panel->getMaxContentWidth());
        $this->assertTrue($panel->hasUnsavedChangesAlerts());

        $expectedGroups = [
            'Bookings & CRM',
            'Catalog & Fleet',
            'Website & SEO',
            'Locations',
            'System & Access',
        ];
        $groupLabels = collect($panel->getNavigationGroups())
            ->map(fn ($group) => $group->getLabel())
            ->values()
            ->all();
        $this->assertSame($expectedGroups, $groupLabels);

        foreach ($panel->getResources() as $resourceClass) {
            $group = $resourceClass::getNavigationGroup();
            $this->assertContains($group, $expectedGroups, "Resource {$resourceClass} belongs to unexpected group [{$group}].");
        }

        foreach ($panel->getPages() as $pageClass) {
            if ($pageClass === Dashboard::class) {
                continue;
            }
            $group = $pageClass::getNavigationGroup();
            $this->assertContains($group, $expectedGroups, "Page {$pageClass} belongs to unexpected group [{$group}].");
        }
    }

    public function test_navigation_badges_global_search_and_operations_dashboard_work_for_super_admin(): void
    {
        $this->seed([
            RbacSeeder::class,
            CmsDefaultPagesSeeder::class,
            PakistanDestinationsSeeder::class,
            SampleFleetSeeder::class,
        ]);

        $admin = $this->makeSuperAdmin();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        // Empty queues return null badges.
        $this->assertNull(BookingResource::getNavigationBadge());
        $this->assertNull(VehicleBookingResource::getNavigationBadge());
        $this->assertNull(InquiryResource::getNavigationBadge());
        $this->assertNull(HotelVerificationResource::getNavigationBadge());
        $this->assertNull(InvoiceResource::getNavigationBadge());

        $tour = Tour::query()->create([
            'code' => 'PP-SKD-901',
            'title' => 'Skardu Horizon Experience',
            'slug' => 'skardu-horizon-experience',
            'summary' => 'Scenic Baltistan journey.',
            'category' => 'sightseeing',
            'tour_categories' => ['sightseeing'],
            'difficulty' => 'easy',
            'duration_days' => 5,
            'duration_nights' => 4,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 95000,
            'base_price_usd' => 350,
            'min_group_size' => 2,
            'max_group_size' => 8,
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $booking = Booking::query()->create([
            'booking_reference' => 'PP-BK-9901',
            'tour_id' => $tour->id,
            'customer_name' => 'Amina Tariq',
            'customer_email' => 'amina@example.com',
            'customer_phone' => '+923001234567',
            'start_date' => now()->addDays(14)->toDateString(),
            'end_date' => now()->addDays(18)->toDateString(),
            'guests_count' => 2,
            'currency' => 'PKR',
            'booking_status' => Booking::STATUS_PENDING_VERIFICATION,
            'payment_status' => Booking::PAYMENT_UNPAID,
            'subtotal' => 190000,
            'total_amount' => 190000,
            'pricing_snapshot' => ['source' => 'test'],
        ]);

        $vehicle = Vehicle::query()->firstOrFail();
        VehicleBooking::query()->create([
            'booking_reference' => 'PP-VH-9902',
            'vehicle_id' => $vehicle->id,
            'customer_name' => 'Zainab Ali',
            'customer_email' => 'zainab@example.com',
            'customer_phone' => '+923111234567',
            'pickup_city' => 'Islamabad',
            'pickup_date' => now()->addDays(10)->toDateString(),
            'dropoff_date' => now()->addDays(13)->toDateString(),
            'days_count' => 4,
            'passengers' => 4,
            'fuel_mode' => 'with_fuel',
            'currency' => 'PKR',
            'daily_rate_pkr' => 18000,
            'estimated_total_pkr' => 72000,
            'daily_rate_usd' => 65,
            'estimated_total_usd' => 260,
            'status' => VehicleBooking::STATUS_PENDING,
        ]);

        Inquiry::query()->create([
            'reference_code' => 'PP-INQ-9903',
            'name' => 'Bilal Raza',
            'email' => 'bilal@example.com',
            'message' => 'Looking for a custom family Skardu trip in July.',
            'consent_accepted' => true,
            'status' => Inquiry::STATUS_NEW,
        ]);

        $hotel = Hotel::query()->first();
        if ($hotel !== null) {
            HotelAvailabilityVerification::query()->create([
                'reference_code' => 'PP-HV-9904',
                'booking_id' => $booking->id,
                'tour_id' => $tour->id,
                'requested_hotel_id' => $hotel->id,
                'check_in_date' => now()->addDays(14)->toDateString(),
                'check_out_date' => now()->addDays(18)->toDateString(),
                'rooms_requested' => 1,
                'status' => HotelAvailabilityVerification::STATUS_PENDING,
            ]);
            $this->assertSame('1', HotelVerificationResource::getNavigationBadge());
        }

        Invoice::query()->create([
            'invoice_number' => 'INV-2026-9905',
            'verification_token' => 'test-verify-token-9905',
            'invoice_type' => Invoice::TYPE_FINAL,
            'booking_id' => $booking->id,
            'currency' => 'PKR',
            'customer_name' => 'Amina Tariq',
            'customer_email' => 'amina@example.com',
            'subtotal' => 190000,
            'total_amount' => 190000,
            'amount_paid' => 0,
            'balance_due' => 190000,
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now(),
        ]);

        $this->assertSame('1', BookingResource::getNavigationBadge());
        $this->assertSame('1', VehicleBookingResource::getNavigationBadge());
        $this->assertSame('1', InquiryResource::getNavigationBadge());
        $this->assertSame('1', InvoiceResource::getNavigationBadge());

        // Global search returns expected matches across Resources.
        $this->assertNotEmpty(TourResource::getGlobalSearchResults('Skardu Horizon'));
        $this->assertNotEmpty(BookingResource::getGlobalSearchResults('PP-BK-9901'));
        $this->assertNotEmpty(CmsPageResource::getGlobalSearchResults('About'));

        $response = $this->get('/admin');
        $response->assertOk();
        $response->assertSee('+ New Tour');
        $response->assertSee('+ New Trek');
        $response->assertSee('Edit Pages');
        $response->assertSee('View Live Site');
        $response->assertSee('Amina Tariq');
        $response->assertSee('Zainab Ali');
        $response->assertSee('Bilal Raza');
    }
}
