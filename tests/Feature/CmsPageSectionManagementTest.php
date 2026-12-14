<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Forms\Support\CmsSectionSchema;
use App\Models\User;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Services\PageBuilderService;
use App\Modules\Cms\Support\ComponentRegistry;
use App\Modules\Destinations\Models\Country;
use App\Modules\Destinations\Models\Region;
use App\Modules\Fleet\Models\Vehicle;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Tours\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CmsPageSectionManagementTest extends TestCase
{
    use RefreshDatabase;

    private function makeCmsStaff(array $permissions = ['cms.view', 'cms.update', 'cms.publish']): User
    {
        $role = Role::query()->firstOrCreate(['name' => 'cms_editor_test', 'guard_name' => 'web']);
        foreach ($permissions as $perm) {
            $p = Permission::query()->firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
            $role->givePermissionTo($p);
        }

        $user = User::query()->create([
            'name' => 'CMS Admin',
            'email' => 'cms-admin@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_component_registry_sanitizes_media_and_icons_across_sections(): void
    {
        $registry = app(ComponentRegistry::class);

        $contentBlock = $registry->validateAndSanitize('content_block', [
            'eyebrow' => 'Story',
            'heading' => 'Discover Hunza',
            'icon' => 'mountain',
            'icon_image_url' => 'cms/icons/peak.png',
            'media_type' => 'video',
            'image_url' => 'cms/media/poster.webp',
            'video_url' => 'cms/videos/clip.mp4',
            'media_position' => 'left',
            'body_html' => '<p>Authentic mountain journeys.</p><script>alert(1)</script>',
            'alignment' => 'left',
            'cta_label' => 'Explore Tours',
            'cta_href' => '/tours',
        ]);

        $this->assertSame('mountain', $contentBlock['icon']);
        $this->assertSame('cms/icons/peak.png', $contentBlock['icon_image_url']);
        $this->assertSame('video', $contentBlock['media_type']);
        $this->assertSame('cms/videos/clip.mp4', $contentBlock['video_url']);
        $this->assertStringNotContainsString('<script>', $contentBlock['body_html']);

        $cardsGrid = $registry->validateAndSanitize('cards_grid', [
            'heading' => 'Why Travel With Us',
            'icon' => 'compass',
            'columns' => 3,
            'cards' => [
                [
                    'title' => 'Licensed Guides',
                    'badge' => 'Verified',
                    'icon' => 'shield-check',
                    'icon_image_url' => 'cms/icons/guide.png',
                    'image_url' => 'cms/cards/guide-card.jpg',
                    'body' => 'Experienced Karakoram mountaineers.',
                    'link_label' => 'Read More',
                    'link_href' => '/about',
                ],
            ],
        ]);

        $this->assertSame('compass', $cardsGrid['icon']);
        $this->assertSame('shield-check', $cardsGrid['cards'][0]['icon']);
        $this->assertSame('cms/cards/guide-card.jpg', $cardsGrid['cards'][0]['image_url']);
        $this->assertSame('Read More', $cardsGrid['cards'][0]['cta_label']);
        $this->assertSame('/about', $cardsGrid['cards'][0]['cta_href']);

        $awards = $registry->validateAndSanitize('awards_strip', [
            'heading' => 'Awards',
            'items' => [
                [
                    'title' => 'DTS Licensed',
                    'subtitle' => 'Pakistan Tourism',
                    'icon' => 'trophy',
                    'icon_image_url' => 'cms/icons/seal.png',
                ],
            ],
        ]);
        $this->assertSame('trophy', $awards['items'][0]['icon']);
        $this->assertSame('cms/icons/seal.png', $awards['items'][0]['icon_image_url']);

        $stories = $registry->validateAndSanitize('stories_guides', [
            'heading' => 'Field Notes',
            'stories' => [
                [
                    'category' => 'Guides',
                    'title' => 'Blossom Timing',
                    'excerpt' => 'Visit Hunza in April.',
                    'image' => 'cms/stories/hunza.jpg',
                    'href' => '/destinations',
                    'icon' => 'book-open',
                ],
            ],
        ]);
        $this->assertSame('book-open', $stories['stories'][0]['icon']);

        $styles = $registry->validateAndSanitize('travel_styles_grid', [
            'heading' => 'Styles',
            'styles' => [
                [
                    'title' => 'Honeymoon',
                    'tagline' => 'Scenic retreats',
                    'href' => '/tours?category=honeymoon',
                    'image' => 'cms/styles/honeymoon.jpg',
                    'icon' => 'heart',
                    'icon_image_url' => 'cms/icons/heart.png',
                    'featured' => true,
                ],
            ],
        ]);
        $this->assertTrue($styles['styles'][0]['featured']);
        $this->assertSame('heart', $styles['styles'][0]['icon']);

        $testimonials = $registry->validateAndSanitize('testimonials', [
            'heading' => 'Reviews',
            'items' => [
                [
                    'quote' => 'Flawless trip.',
                    'author_name' => 'Amina',
                    'author_origin' => 'Lahore',
                    'trip_context' => 'Skardu',
                    'avatar_url' => 'cms/avatars/amina.jpg',
                    'rating' => 5,
                    'is_sample' => false,
                ],
            ],
        ]);
        $this->assertSame(5, $testimonials['items'][0]['rating']);
        $this->assertSame('cms/avatars/amina.jpg', $testimonials['items'][0]['avatar_url']);

        $gallery = $registry->validateAndSanitize('image_gallery', [
            'heading' => 'Gallery',
            'images' => [
                [
                    'media_type' => 'video',
                    'url' => 'cms/gallery/poster.jpg',
                    'video_url' => 'cms/videos/reel.mp4',
                    'alt' => 'Karakoram Reel',
                    'caption' => 'Karakoram Highway',
                ],
            ],
        ]);
        $this->assertSame('video', $gallery['images'][0]['media_type']);
        $this->assertSame('cms/videos/reel.mp4', $gallery['images'][0]['video_url']);

        $cta = $registry->validateAndSanitize('cta_banner', [
            'heading' => 'Ready to Explore?',
            'icon' => 'sparkles',
            'image_url' => 'cms/media/cta-bg.jpg',
        ]);
        $this->assertSame('sparkles', $cta['icon']);
        $this->assertSame('cms/media/cta-bg.jpg', $cta['image_url']);

        $offers = $registry->validateAndSanitize('offers_newsletter', [
            'badge' => 'Member Deals',
            'heading' => 'Special Offers',
            'image_caption' => 'Autumn Colors',
            'icon' => 'mail',
            'image_url' => 'cms/media/offers.jpg',
        ]);
        $this->assertSame('Member Deals', $offers['badge']);
        $this->assertSame('mail', $offers['icon']);
    }

    public function test_cms_section_schema_ignores_stale_json_unless_advanced_toggle_enabled(): void
    {
        $saved = CmsSectionSchema::normalizeSectionForSave([
            'component_type' => 'cards_grid',
            'is_visible' => true,
            'device_visibility' => 'all',
            'style_preset' => 'default',
            'show_advanced_json' => false,
            'config' => [
                'heading' => 'New Heading',
                'image_url' => null,
            ],
            'config_json' => json_encode([
                'heading' => 'Old Heading',
                'image_url' => 'cms/media/old-deleted.jpg',
            ]),
        ]);

        $this->assertSame('New Heading', $saved['config']['heading']);
        $this->assertNull($saved['config']['image_url']);

        $advanced = CmsSectionSchema::normalizeSectionForSave([
            'component_type' => 'cards_grid',
            'show_advanced_json' => true,
            'config' => ['heading' => 'Ignored Visual'],
            'config_json' => json_encode(['heading' => 'Raw Override Heading']),
        ]);

        $this->assertSame('Raw Override Heading', $advanced['config']['heading']);

        $formNormalized = CmsSectionSchema::normalizeConfigForForm([
            'icon_image_url' => '/storage/uploads/cms/icons/test.png',
            'cards' => [
                ['link_label' => 'Open', 'link_href' => '/tours'],
            ],
        ]);
        $this->assertSame('cms/icons/test.png', $formNormalized['icon_image_url']);
        $this->assertSame('Open', $formNormalized['cards'][0]['cta_label']);
    }

    public function test_cms_page_section_policy_authorizes_staff_and_denies_customers(): void
    {
        $staff = $this->makeCmsStaff();
        $customer = User::query()->create([
            'name' => 'Traveler User',
            'email' => 'traveler@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Customer,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $section = new CmsPageSection(['component_type' => 'content_block']);

        $this->assertTrue($staff->can('viewAny', CmsPageSection::class));
        $this->assertTrue($staff->can('create', CmsPageSection::class));
        $this->assertTrue($staff->can('update', $section));
        $this->assertTrue($staff->can('delete', $section));

        $this->assertFalse($customer->can('viewAny', CmsPageSection::class));
        $this->assertFalse($customer->can('create', CmsPageSection::class));
        $this->assertFalse($customer->can('update', $section));
        $this->assertFalse($customer->can('delete', $section));
    }

    public function test_published_page_renders_custom_section_media_and_icons(): void
    {
        $staff = $this->makeCmsStaff();
        $builder = app(PageBuilderService::class);

        $builder->createPage(
            actor: $staff,
            pageData: [
                'title' => 'Media Showcase Page',
                'slug' => 'media-showcase-test',
                'is_homepage' => false,
            ],
            sections: [
                [
                    'component_type' => 'content_block',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'surface',
                    'config' => [
                        'eyebrow' => 'Showcase',
                        'heading' => 'Glacier Stories',
                        'icon' => 'mountain',
                        'media_type' => 'video',
                        'video_url' => 'cms/videos/glacier.mp4',
                        'image_url' => 'cms/media/glacier-poster.jpg',
                        'media_position' => 'right',
                        'body_html' => '<p>Custom visual block with video and icon.</p>',
                        'cta_label' => 'View Treks',
                        'cta_href' => '/treks',
                    ],
                ],
                [
                    'component_type' => 'cards_grid',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'default',
                    'config' => [
                        'heading' => 'Curated Highlights',
                        'icon_image_url' => 'cms/icons/custom-heading-badge.png',
                        'columns' => 3,
                        'cards' => [
                            [
                                'title' => 'Guided 4x4 Overland',
                                'icon' => 'car',
                                'image_url' => 'cms/cards/overland.jpg',
                                'body' => 'Full mountain support.',
                                'cta_label' => 'See Fleet',
                                'cta_href' => '/fleet',
                            ],
                        ],
                    ],
                ],
                [
                    'component_type' => 'testimonials',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'emerald',
                    'config' => [
                        'heading' => 'Traveler Voices',
                        'items' => [
                            [
                                'quote' => 'Best expedition team in Gilgit.',
                                'author_name' => 'Bilal Khan',
                                'author_origin' => 'Karachi',
                                'avatar_url' => 'cms/avatars/bilal.jpg',
                                'rating' => 5,
                            ],
                        ],
                    ],
                ],
            ],
            publishImmediately: true,
        );

        $response = $this->get('/media-showcase-test');

        $response->assertOk();
        $response->assertSee('Glacier Stories');
        $response->assertSee('/storage/uploads/cms/videos/glacier.mp4');
        $response->assertSee('/storage/uploads/cms/media/glacier-poster.jpg');
        $response->assertSee('/storage/uploads/cms/icons/custom-heading-badge.png');
        $response->assertSee('/storage/uploads/cms/cards/overland.jpg');
        $response->assertSee('/storage/uploads/cms/avatars/bilal.jpg');
        $response->assertSee('Guided 4x4 Overland');
    }

    public function test_homepage_slider_sections_render_up_to_ten_records_with_lazy_media(): void
    {
        $staff = $this->makeCmsStaff();

        $country = Country::query()->create([
            'name' => 'Pakistan',
            'iso_code' => 'PK',
            'slug' => 'pakistan',
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 12; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            Tour::query()->create([
                'code' => "SLD-TR-{$num}",
                'title' => "Slider Tour #{$num}",
                'slug' => "slider-tour-{$num}",
                'category' => 'sightseeing',
                'status' => Tour::STATUS_PUBLISHED,
                'published_at' => now(),
                'duration_days' => 5,
                'duration_nights' => 4,
                'min_guests' => 1,
                'max_guests' => 12,
                'booking_lead_days' => 2,
                'booking_window_days' => 365,
                'difficulty' => 'easy',
                'summary' => 'Scenic tour package.',
                'description_html' => '<p>Tour summary.</p>',
                'pricing_model' => Tour::PRICING_PER_PERSON,
                'base_price_pkr' => 80000,
                'base_price_usd' => 290,
            ]);

            Tour::query()->create([
                'code' => "SLD-TK-{$num}",
                'title' => "Slider Trek #{$num}",
                'slug' => "slider-trek-{$num}",
                'category' => 'trekking',
                'status' => Tour::STATUS_PUBLISHED,
                'published_at' => now(),
                'duration_days' => 7,
                'duration_nights' => 6,
                'min_guests' => 2,
                'max_guests' => 12,
                'booking_lead_days' => 2,
                'booking_window_days' => 365,
                'difficulty' => 'challenging',
                'summary' => 'Alpine trekking route.',
                'description_html' => '<p>Trek overview.</p>',
                'pricing_model' => Tour::PRICING_PER_PERSON,
                'base_price_pkr' => 120000,
                'base_price_usd' => 450,
            ]);

            if ($i <= 10) {
                Region::query()->create([
                    'country_id' => $country->id,
                    'name' => "Slider Region #{$num}",
                    'region_type' => 'province',
                    'slug' => "slider-region-{$num}",
                    'sort_order' => $i,
                    'is_active' => true,
                ]);
            }

            Vehicle::query()->create([
                'code' => "SLD-CAR-{$num}",
                'name' => "Slider Car #{$num}",
                'slug' => "slider-car-{$num}",
                'vehicle_type' => 'suv_4x4',
                'make' => 'Toyota',
                'model' => 'Prado',
                'model_year' => 2023,
                'passenger_capacity' => 5 + $i,
                'luggage_capacity' => 4,
                'transmission' => 'automatic',
                'drivetrain' => '4x4',
                'fuel_type' => 'diesel',
                'has_ac' => true,
                'driver_always_included' => true,
                'status' => Vehicle::STATUS_ACTIVE,
                'summary' => 'Mountain vehicle.',
            ]);
        }

        $awardItems = [];
        for ($i = 1; $i <= 12; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $awardItems[] = [
                'title' => "Award Badge #{$num}",
                'subtitle' => 'Verified credential',
                'icon' => 'badge-check',
            ];
        }

        app(PageBuilderService::class)->createPage(
            actor: $staff,
            pageData: [
                'title' => 'Slider Verification Page',
                'slug' => 'slider-verification-test',
                'is_homepage' => false,
            ],
            sections: [
                [
                    'component_type' => 'featured_tours_grid',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'surface',
                    'config' => ['heading' => 'Featured Tour Packages', 'limit' => 8],
                ],
                [
                    'component_type' => 'popular_treks_grid',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'default',
                    'config' => ['heading' => 'Popular Treks', 'limit' => 4],
                ],
                [
                    'component_type' => 'destination_grid',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'surface',
                    'config' => ['heading' => 'Destinations'],
                ],
                [
                    'component_type' => 'vehicles_carousel',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'default',
                    'config' => ['heading' => 'Cars Available'],
                ],
                [
                    'component_type' => 'awards_strip',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'emerald',
                    'config' => ['heading' => 'Awards and Recognitions', 'items' => $awardItems],
                ],
            ],
            publishImmediately: true,
        );

        $response = $this->get('/slider-verification-test');

        $response->assertOk();
        $response->assertSee('data-horizontal-slider');
        $response->assertSee('loading="lazy"', false);
        $response->assertSee('decoding="async"', false);
        $response->assertSee('fetchpriority="low"', false);

        // 10th record rendered, 11th excluded across every section
        $response->assertSee('Slider Tour #10');
        $response->assertDontSee('Slider Tour #11');

        $response->assertSee('Slider Trek #10');
        $response->assertDontSee('Slider Trek #11');

        $response->assertSee('Slider Region #10');

        $response->assertSee('Slider Car #10');
        $response->assertDontSee('Slider Car #11');

        $response->assertSee('Award Badge #10');
        $response->assertDontSee('Award Badge #11');
    }
}
