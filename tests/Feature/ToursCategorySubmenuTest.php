<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cms\Services\MenuService;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Services\TourCatalogService;
use Database\Seeders\ToursSubmenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ToursCategorySubmenuTest extends TestCase
{
    use RefreshDatabase;

    private function makeTourEditor(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'tour_editor_test', 'guard_name' => 'web']);
        foreach (['tours.create', 'tours.update', 'tours.publish'] as $perm) {
            $p = Permission::query()->firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $role->givePermissionTo($p);
        }

        $user = User::query()->create([
            'name' => 'Tour Admin',
            'email' => 'tour-cat-admin@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_tour_catalog_service_saves_valid_multi_categories_and_category_pages_filter_correctly(): void
    {
        $admin = $this->makeTourEditor();
        $catalog = app(TourCatalogService::class);

        $savedTour = $catalog->saveTour($admin, null, [
            'title' => 'Hunza Executive Family Retreat',
            'slug' => 'hunza-executive-family-retreat',
            'code' => 'PP-FAM-LUX-01',
            'category' => 'family',
            'tour_categories' => ['family', 'luxury', 'invalid_ignored_cat', 'family'],
            'difficulty' => 'easy',
            'duration_days' => 6,
            'duration_nights' => 5,
            'min_guests' => 2,
            'max_guests' => 10,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 140000,
            'base_price_usd' => 510,
            'summary' => 'Luxury family getaway in Hunza.',
            'description_html' => '<p>Private resort & SUV package.</p>',
        ]);
        $savedTour->forceFill([
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->save();

        $this->assertSame(['family', 'luxury'], $savedTour->fresh()->tour_categories);
        $this->assertSame(['family', 'luxury'], $savedTour->fresh()->allCategoryKeys());

        $trek = $catalog->saveTour($admin, null, [
            'title' => 'K2 Base Camp Expedition',
            'slug' => 'k2-base-camp-cat-test',
            'code' => 'TRK-K2-CAT',
            'category' => 'trekking',
            'difficulty' => 'expedition',
            'duration_days' => 14,
            'duration_nights' => 13,
            'min_guests' => 2,
            'max_guests' => 12,
            'pricing_model' => Tour::PRICING_CUSTOM_QUOTE,
            'summary' => 'Alpine trek only.',
        ]);
        $trek->forceFill([
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->save();

        $this->get('/family-tour')
            ->assertOk()
            ->assertSee('Family Tour Packages in Pakistan')
            ->assertSee('Hunza Executive Family Retreat')
            ->assertDontSee('K2 Base Camp Expedition');

        $this->get('/luxury-tours')
            ->assertOk()
            ->assertSee('Luxury Tours Across Pakistan')
            ->assertSee('Hunza Executive Family Retreat')
            ->assertDontSee('K2 Base Camp Expedition');

        $this->get('/tours?category=family')
            ->assertOk()
            ->assertSee('Hunza Executive Family Retreat');

        $this->get('/corporate-tours')
            ->assertOk()
            ->assertSee('Corporate Tours & Executive Retreats')
            ->assertDontSee('Hunza Executive Family Retreat')
            ->assertSee('Request a Custom Corporate Tours');

        $this->get('/religious-tours')
            ->assertOk()
            ->assertSee('Religious & Pilgrimage Tours in Pakistan');

        $this->get('/historical-tours')
            ->assertOk()
            ->assertSee('Historical & Heritage Tours in Pakistan');
    }

    public function test_tours_submenu_seeder_populates_header_and_mobile_menus_idempotently(): void
    {
        $this->seed(ToursSubmenuSeeder::class);
        $this->seed(ToursSubmenuSeeder::class);

        $menuService = app(MenuService::class);

        foreach (['header', 'mobile'] as $location) {
            $tree = $menuService->getItemsForLocation($location);
            $toursNode = collect($tree)->firstWhere('label', 'Tours');
            $this->assertNotNull($toursNode, "Missing Tours parent in {$location} menu.");

            $children = $toursNode['children'] ?? [];
            $this->assertCount(5, $children);
            $this->assertSame(
                ['Family Tour', 'Corporate Tours', 'Luxury Tours', 'Religious Tours', 'Historical Tours'],
                array_column($children, 'label')
            );
            $this->assertSame(
                ['/family-tour', '/corporate-tours', '/luxury-tours', '/religious-tours', '/historical-tours'],
                array_column($children, 'url')
            );
        }

        $this->get('/tours')
            ->assertOk()
            ->assertSee('Family Tour')
            ->assertSee('Corporate Tours')
            ->assertSee('Luxury Tours')
            ->assertSee('Religious Tours')
            ->assertSee('Historical Tours')
            ->assertSee('/family-tour')
            ->assertSee('/corporate-tours')
            ->assertSee('/luxury-tours')
            ->assertSee('/religious-tours')
            ->assertSee('/historical-tours');
    }
}
