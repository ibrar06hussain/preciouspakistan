<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Policies\CmsPagePolicy;
use App\Modules\Cms\Services\PageBuilderService;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Nomads\Models\NomadLocation;
use App\Modules\Tours\Models\Tour;
use Database\Seeders\DestinationsSubmenuSeeder;
use Database\Seeders\DynamicSitePagesSeeder;
use Database\Seeders\PakistanDestinationsSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SampleFleetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DynamicEditablePagesTest extends TestCase
{
    use RefreshDatabase;

    private function makeCmsAdmin(): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'cms_admin_test', 'guard_name' => 'web']);
        foreach (['cms.view', 'cms.update', 'cms.publish', 'cms.delete'] as $perm) {
            $p = Permission::query()->firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $role->givePermissionTo($p);
        }

        $user = User::query()->create([
            'name' => 'CMS Admin',
            'email' => 'cms-dynamic-admin@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_dynamic_site_pages_seeder_creates_all_18_system_pages_idempotently_and_preserves_admin_edits(): void
    {
        $this->seed([
            RbacSeeder::class,
            PakistanDestinationsSeeder::class,
            DestinationsSubmenuSeeder::class,
            DynamicSitePagesSeeder::class,
        ]);

        foreach (CmsPage::SYSTEM_SLUGS as $slug) {
            $page = CmsPage::query()->where('slug', $slug)->with('publishedVersion.sections')->first();
            $this->assertNotNull($page, "Expected system CMS page [{$slug}] to be seeded.");
            $this->assertTrue($page->isSystemPage());
            $this->assertSame(CmsPage::STATUS_PUBLISHED, $page->status);
            $this->assertNotNull($page->publishedVersion);
            $this->assertTrue(
                $page->publishedVersion->sections->contains('component_type', 'live_catalog'),
                "System CMS page [{$slug}] should include a movable live_catalog section."
            );
        }

        $admin = $this->makeCmsAdmin();
        $builder = app(PageBuilderService::class);
        $toursPage = CmsPage::query()->where('slug', 'tours')->firstOrFail();

        $builder->saveDraft(
            actor: $admin,
            page: $toursPage,
            pageData: ['title' => 'Custom Admin Tours Title'],
            sections: [
                [
                    'component_type' => 'hero_banner',
                    'style_preset' => 'dark',
                    'config' => [
                        'heading' => 'Admin Customized Tours Hero Heading',
                        'subheading' => 'Edited inside CMS Builder.',
                        'show_search_bar' => false,
                    ],
                ],
                [
                    'component_type' => 'live_catalog',
                    'style_preset' => 'default',
                    'config' => ['catalog_source' => 'auto'],
                ],
            ]
        );
        $builder->publishPage($admin, $toursPage);

        $this->seed(DynamicSitePagesSeeder::class);

        $reloaded = CmsPage::query()->where('slug', 'tours')->with('publishedVersion.sections')->firstOrFail();
        $this->assertSame('Custom Admin Tours Title', $reloaded->title);
        $this->assertSame(
            'Admin Customized Tours Hero Heading',
            $reloaded->publishedVersion->sections->firstWhere('component_type', 'hero_banner')->config['heading']
        );
    }

    public function test_admin_can_customize_and_reorder_sections_on_system_pages_dynamically(): void
    {
        $this->seed([
            RbacSeeder::class,
            PakistanDestinationsSeeder::class,
            DestinationsSubmenuSeeder::class,
            SampleFleetSeeder::class,
            DynamicSitePagesSeeder::class,
        ]);

        $hunza = Destination::query()->where('slug', 'hunza')->firstOrFail();
        Tour::query()->create([
            'code' => 'PP-FAM-001',
            'title' => 'Dynamic Family Hunza Retreat',
            'slug' => 'dynamic-family-hunza-retreat',
            'summary' => 'Family getaway in Hunza.',
            'category' => 'family',
            'tour_categories' => ['family'],
            'difficulty' => 'easy',
            'duration_days' => 5,
            'duration_nights' => 4,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 75000,
            'base_price_usd' => 280,
            'min_group_size' => 2,
            'max_group_size' => 10,
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ])->destinations()->sync([$hunza->id => ['sort_order' => 1, 'is_primary' => true]]);

        Tour::query()->create([
            'code' => 'PP-TRK-001',
            'title' => 'K2 Alpine Base Camp Trek',
            'slug' => 'k2-alpine-base-camp-trek',
            'summary' => 'High-altitude expedition.',
            'category' => 'trekking',
            'tour_categories' => ['trekking'],
            'trek_grade' => 'hard_to_technical',
            'difficulty' => 'challenging',
            'duration_days' => 14,
            'duration_nights' => 13,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 295000,
            'base_price_usd' => 1100,
            'min_group_size' => 2,
            'max_group_size' => 12,
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        NomadLocation::query()->create([
            'region_id' => $hunza->region_id,
            'destination_id' => $hunza->id,
            'name' => 'Hunza Mountain Hub',
            'slug' => 'hunza-mountain-hub',
            'internet_provider' => 'SCOM Fiber',
            'advertised_download_mbps' => 100,
            'power_source' => 'Hydro + Solar Hybrid',
            'status' => NomadLocation::STATUS_ACTIVE,
        ]);

        $admin = $this->makeCmsAdmin();
        $builder = app(PageBuilderService::class);

        $pagesToCustomize = [
            '/tours' => 'tours',
            '/family-tour' => 'family-tour',
            '/skardu' => 'skardu',
            '/fleet' => 'fleet',
            '/treks' => 'treks',
            '/destinations' => 'destinations',
            '/digital-nomads' => 'digital-nomads',
        ];

        foreach ($pagesToCustomize as $urlPath => $slug) {
            $page = CmsPage::query()->where('slug', $slug)->firstOrFail();
            $customHero = "Dynamic Hero For {$slug}";
            $customBlockTitle = "Admin Placed Intro Above Catalog {$slug}";

            $builder->saveDraft(
                actor: $admin,
                page: $page,
                pageData: ['title' => $page->title],
                sections: [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => 'CMS Managed',
                            'heading' => $customHero,
                            'subheading' => 'Updated via Page Builder.',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'content_block',
                        'style_preset' => 'default',
                        'config' => [
                            'icon' => 'shield-check',
                            'heading' => $customBlockTitle,
                            'body_html' => '<p>This custom CMS block is placed above the live listing.</p>',
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => ['catalog_source' => 'auto'],
                    ],
                ]
            );
            $builder->publishPage($admin, $page);
            Cache::flush();

            $response = $this->get($urlPath);
            $response->assertOk();
            $html = $response->getContent();
            $this->assertStringContainsString($customHero, $html);
            $this->assertStringContainsString($customBlockTitle, $html);

            $blockPos = strpos($html, $customBlockTitle);
            $catalogPos = strpos($html, 'data-cms-section="live_catalog"');
            $this->assertNotFalse($blockPos);
            $this->assertNotFalse($catalogPos);
            $this->assertLessThan($catalogPos, $blockPos, "Expected custom block before live_catalog on {$urlPath}");
        }

        // Verify live models still render inside the dynamic live_catalog slots.
        $this->get('/family-tour')->assertSee('Dynamic Family Hunza Retreat');
        $this->get('/treks')->assertSee('K2 Alpine Base Camp Trek');
        $this->get('/digital-nomads')->assertSee('Hunza Mountain Hub');
        $this->assertGreaterThan(0, Vehicle::query()->where('status', Vehicle::STATUS_ACTIVE)->count());
    }

    public function test_system_pages_are_protected_from_deletion_and_slug_breakage(): void
    {
        $this->seed([RbacSeeder::class, DynamicSitePagesSeeder::class]);

        $admin = $this->makeCmsAdmin();
        $builder = app(PageBuilderService::class);
        $policy = new CmsPagePolicy;

        $systemPage = CmsPage::query()->where('slug', 'tours')->firstOrFail();
        $customPage = $builder->createPage(
            actor: $admin,
            pageData: [
                'title' => 'Bespoke Promo',
                'slug' => 'bespoke-promo',
                'is_homepage' => false,
            ],
            sections: [
                [
                    'component_type' => 'content_block',
                    'style_preset' => 'default',
                    'config' => ['heading' => 'Promo', 'body_html' => '<p>Hello</p>'],
                ],
            ],
            publishImmediately: true,
        );

        $this->assertFalse($policy->delete($admin, $systemPage));
        $this->assertTrue($policy->delete($admin, $customPage));

        $builder->saveDraft(
            actor: $admin,
            page: $systemPage,
            pageData: [
                'title' => 'Tours Catalog Updated',
                'slug' => 'hacked-slug',
                'is_homepage' => true,
            ],
            sections: [
                [
                    'component_type' => 'live_catalog',
                    'style_preset' => 'default',
                    'config' => ['catalog_source' => 'auto'],
                ],
            ]
        );

        $systemPage->refresh();
        $this->assertSame('tours', $systemPage->slug);
        $this->assertFalse($systemPage->is_homepage);
        $this->assertSame('Tours Catalog Updated', $systemPage->title);
    }

    public function test_custom_cms_page_can_embed_live_catalog_with_category_filter(): void
    {
        $this->seed(RbacSeeder::class);

        Tour::query()->create([
            'code' => 'PP-LUX-001',
            'title' => 'Signature Luxury Hunza Escape',
            'slug' => 'signature-luxury-hunza-escape',
            'summary' => 'Chauffeur-driven luxury tour.',
            'category' => 'luxury',
            'tour_categories' => ['luxury'],
            'difficulty' => 'easy',
            'duration_days' => 6,
            'duration_nights' => 5,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 185000,
            'base_price_usd' => 690,
            'min_group_size' => 2,
            'max_group_size' => 6,
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        Tour::query()->create([
            'code' => 'PP-FAM-002',
            'title' => 'Standard Family Murree Trip',
            'slug' => 'standard-family-murree-trip',
            'summary' => 'Short family holiday.',
            'category' => 'family',
            'tour_categories' => ['family'],
            'difficulty' => 'easy',
            'duration_days' => 3,
            'duration_nights' => 2,
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 35000,
            'base_price_usd' => 130,
            'min_group_size' => 2,
            'max_group_size' => 10,
            'status' => Tour::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $admin = $this->makeCmsAdmin();
        app(PageBuilderService::class)->createPage(
            actor: $admin,
            pageData: [
                'title' => 'Luxury Showcase',
                'slug' => 'luxury-showcase',
                'is_homepage' => false,
            ],
            sections: [
                [
                    'component_type' => 'hero_banner',
                    'style_preset' => 'dark',
                    'config' => [
                        'heading' => 'Bespoke Luxury Collection',
                        'show_search_bar' => false,
                    ],
                ],
                [
                    'component_type' => 'live_catalog',
                    'style_preset' => 'default',
                    'config' => [
                        'catalog_source' => 'tours',
                        'category_filter' => 'luxury',
                        'heading' => 'Handpicked Luxury Packages',
                    ],
                ],
            ],
            publishImmediately: true,
        );

        $response = $this->get('/luxury-showcase');
        $response->assertOk();
        $response->assertSee('Bespoke Luxury Collection');
        $response->assertSee('Handpicked Luxury Packages');
        $response->assertSee('Signature Luxury Hunza Escape');
        $response->assertDontSee('Standard Family Murree Trip');
    }
}
