<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Blog\Models\BlogPost;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Models\CmsPageVersion;
use App\Modules\Cms\Services\PageRendererService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BlogSetupSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSamplePosts();
        $this->insertHomepageBlogsSliderAfterCars();
    }

    private function seedSamplePosts(): void
    {
        $posts = [
            [
                'slug' => 'best-time-to-visit-hunza-and-skardu',
                'title' => 'Blossom & Autumn Calendar: Best Time to Visit Hunza and Skardu',
                'category' => 'seasonal_guide',
                'tags' => ['Hunza', 'Skardu', 'Blossom', 'Autumn'],
                'excerpt' => 'A month-by-month planning guide covering apricot and cherry blossoms in March–April, open high passes in summer, and golden October foliage.',
                'body_html' => '<p>Northern Pakistan transforms dramatically across the four seasons, making timing one of the most important choices when planning a Hunza or Skardu journey.</p><h3>Spring Blossoms (Late March – Mid April)</h3><p>Apricot, almond, and cherry orchards across Karimabad, Altit, Nagar, and Shigar burst into white and pink blossoms against snow-dusted peaks. Roads along the Karakoram Highway remain open with crisp daytime temperatures.</p><h3>High-Pass Summer (June – August)</h3><p>Summer opens Deosai National Park, Babusar Top, and Khunjerab Pass, making it ideal for family road trips, glacier viewpoints, and high-altitude lakes.</p><h3>Golden Autumn (October – Early November)</h3><p>Poplar, willow, and apricot groves turn bright gold and crimson across Hunza, Phander, and Skardu—widely considered the most photogenic season in Gilgit-Baltistan.</p>',
                'hero_image_url' => '/images/samples/desktop/dest-hunza.svg',
                'hero_image_mobile_url' => '/images/samples/mobile/dest-hunza.svg',
                'author_name' => 'Precious Pakistan Editorial',
                'read_time_minutes' => 5,
                'status' => BlogPost::STATUS_PUBLISHED,
                'published_at' => now()->subDays(12),
                'is_featured' => true,
                'is_sample_content' => true,
                'seo_title' => 'Best Time to Visit Hunza & Skardu — Precious Pakistan',
                'seo_description' => 'Month-by-month guide to spring blossoms, summer high passes, and golden autumn in Hunza and Skardu.',
            ],
            [
                'slug' => 'karakoram-highway-road-trip-guide',
                'title' => 'Karakoram Highway Road Trip: Islamabad to Khunjerab Pass',
                'category' => 'road_trips_fleet',
                'tags' => ['Karakoram Highway', '4x4 SUV', 'Road Trip', 'Khunjerab'],
                'excerpt' => 'Essential stops, vehicle choices, driving times, and mountain safety tips along one of the highest paved international highways on Earth.',
                'body_html' => '<p>Stretching from the foothills near Islamabad all the way to the 4,693-meter Khunjerab Pass, the Karakoram Highway (KKH) is an unforgettable overland adventure.</p><h3>Recommended Vehicle & Driver</h3><p>While paved sedans handle Islamabad to Naran or lower KKH stretches well, a company-operated 4x4 SUV (Prado or Land Cruiser) with an experienced mountain driver is strongly recommended for side valleys like Hopper, Attabad, Shimshal, and Deosai.</p><h3>Unmissable Stops Along the Route</h3><ul><li><strong>Chilas &amp; Nanga Parbat Viewpoint:</strong> Clear-morning views of the ninth-highest peak in the world.</li><li><strong>Junction of Three Great Ranges:</strong> Where the Himalaya, Karakoram, and Hindu Kush meet near Jaglot.</li><li><strong>Attabad Lake &amp; Passu Cones:</strong> Turquoise glacial water followed by the dramatic cathedral peaks of Gojal.</li></ul>',
                'hero_image_url' => '/images/samples/desktop/car-prado.svg',
                'hero_image_mobile_url' => '/images/samples/mobile/car-prado.svg',
                'author_name' => 'Fleet & Operations Desk',
                'read_time_minutes' => 6,
                'status' => BlogPost::STATUS_PUBLISHED,
                'published_at' => now()->subDays(9),
                'is_featured' => true,
                'is_sample_content' => true,
                'seo_title' => 'Karakoram Highway Road Trip Guide — Precious Pakistan',
                'seo_description' => 'Plan your Islamabad to Khunjerab Pass overland trip with recommended 4x4 vehicles, stops, and mountain driving tips.',
            ],
            [
                'slug' => 'northern-pakistan-trekking-permits-and-packing-checklist',
                'title' => 'Northern Pakistan Trekking Permits, Acclimatization & Packing Checklist',
                'category' => 'trekking_peaks',
                'tags' => ['Trekking', 'K2 Base Camp', 'Permits', 'Packing'],
                'excerpt' => 'Everything trekkers need to prepare before heading onto Karakoram, Himalayan, or Hindu Kush trails—from layering systems to licensed guides.',
                'body_html' => '<p>Whether you are hiking to Fairy Meadows and Nanga Parbat Base Camp or attempting the iconic Baltoro Glacier trek to K2 Base Camp, thorough preparation keeps high-altitude journeys safe and enjoyable.</p><h3>Permits &amp; Local Support</h3><p>Restricted-zone treks require official trekking permits, environmental fees, and licensed mountain guides coordinated ahead of arrival through an authorized Pakistan tour operator.</p><h3>Core Packing Essentials</h3><ul><li>Three-season layered apparel (moisture-wicking base, fleece mid-layer, windproof shell, and down jacket).</li><li>Broken-in waterproof trekking boots with wool socks and camp sandals.</li><li>UV-400 sunglasses, high-SPF sunscreen, personal first-aid kit, and insulated water bottles.</li></ul>',
                'hero_image_url' => '/images/samples/desktop/tour-hunza.svg',
                'hero_image_mobile_url' => '/images/samples/mobile/tour-hunza.svg',
                'author_name' => 'Expedition Leaders Team',
                'read_time_minutes' => 5,
                'status' => BlogPost::STATUS_PUBLISHED,
                'published_at' => now()->subDays(6),
                'is_featured' => false,
                'is_sample_content' => true,
                'seo_title' => 'Northern Pakistan Trekking Permits & Packing Checklist — Precious Pakistan',
                'seo_description' => 'Prepare for Karakoram and Himalayan treks in Pakistan with our guide to permits, acclimatization, and packing.',
            ],
            [
                'slug' => 'cultural-heritage-trail-lahore-taxila-hunza',
                'title' => '5,000 Years of Heritage: Combining Lahore, Taxila & Silk Road Forts',
                'category' => 'culture_heritage',
                'tags' => ['Heritage', 'Lahore', 'Taxila', 'Baltit Fort'],
                'excerpt' => 'Connect UNESCO Mughal monuments, ancient Gandhara Buddhist monasteries, and 700-year-old Baltit & Altit Forts in one seamless itinerary.',
                'body_html' => '<p>Pakistan is home to some of Asia’s richest archaeological and architectural treasures—spanning Indus Valley settlements, Gandhara Buddhism, Mughal artistry, and Silk Road mountain kingdoms.</p><h3>Lahore &amp; Taxila</h3><p>Begin in Lahore’s Walled City at Badshahi Mosque, Lahore Fort, and Wazir Khan Mosque before heading north to Taxila’s ancient monasteries and museum collections.</p><h3>Silk Road Forts of Hunza &amp; Shigar</h3><p>Fly or drive north to explore restored royal residences including Baltit Fort, Altit Fort, and Shigar Fort, where traditional stone-and-timber architecture meets dramatic alpine valleys.</p>',
                'hero_image_url' => '/images/samples/desktop/dest-hunza.svg',
                'hero_image_mobile_url' => '/images/samples/mobile/dest-hunza.svg',
                'author_name' => 'Cultural Heritage Desk',
                'read_time_minutes' => 4,
                'status' => BlogPost::STATUS_PUBLISHED,
                'published_at' => now()->subDays(3),
                'is_featured' => false,
                'is_sample_content' => true,
                'seo_title' => 'Pakistan Cultural Heritage Trail: Lahore, Taxila & Silk Road Forts',
                'seo_description' => 'Explore UNESCO heritage sites across Lahore, Taxila, and Northern Pakistan’s historic forts.',
            ],
        ];

        foreach ($posts as $post) {
            BlogPost::query()->firstOrCreate(
                ['slug' => $post['slug']],
                $post
            );
        }
    }

    private function insertHomepageBlogsSliderAfterCars(): void
    {
        $homepage = CmsPage::query()->where('is_homepage', true)->first();
        if ($homepage === null) {
            return;
        }

        $versionIds = array_values(array_unique(array_filter([
            $homepage->published_version_id,
            $homepage->draft_version_id,
        ])));

        if ($versionIds === []) {
            return;
        }

        DB::transaction(function () use ($versionIds): void {
            foreach ($versionIds as $versionId) {
                $version = CmsPageVersion::query()->with('sections')->find($versionId);
                if ($version === null) {
                    continue;
                }

                if ($version->sections->contains('component_type', 'blogs_slider')) {
                    continue;
                }

                $sections = $version->sections->sortBy('sort_order')->values();
                $carsIndex = $sections->search(fn (CmsPageSection $s): bool => $s->component_type === 'vehicles_carousel');
                $insertPosition = $carsIndex !== false ? ((int) $carsIndex + 1) : $sections->count();

                // Shift sections at or after insertPosition down by 1.
                foreach ($sections as $idx => $sec) {
                    $newOrder = $idx >= $insertPosition ? $idx + 1 : $idx;
                    if ((int) $sec->sort_order !== $newOrder) {
                        $sec->forceFill(['sort_order' => $newOrder])->save();
                    }
                }

                $version->sections()->create([
                    'section_key' => 'sec_'.Str::lower(Str::random(10)),
                    'component_type' => 'blogs_slider',
                    'sort_order' => $insertPosition,
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'surface',
                    'config' => [
                        'eyebrow' => 'Travel Journal',
                        'heading' => 'Latest Blogs & Travel Guides',
                        'subtitle' => 'First-hand mountain notes, seasonal guides, and practical Pakistan travel tips.',
                        'limit' => 10,
                        'cta_label' => 'View All Blogs',
                        'cta_href' => '/blogs',
                    ],
                ]);
            }
        });

        app(PageRendererService::class)->invalidatePage($homepage);
    }
}
