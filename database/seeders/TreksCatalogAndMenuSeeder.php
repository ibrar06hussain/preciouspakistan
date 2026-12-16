<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsMenuItem;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Services\MenuService;
use App\Modules\Cms\Services\PageBuilderService;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Destinations\Models\UrlRedirect;
use App\Modules\Hotels\Models\Hotel;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Models\TourDayHotel;
use App\Modules\Tours\Models\TourPackageTier;
use App\Modules\Tours\Services\TourCatalogService;
use Illuminate\Database\Seeder;

class TreksCatalogAndMenuSeeder extends Seeder
{
    public function run(
        TourCatalogService $catalog,
        PageBuilderService $pages,
        MenuService $menus,
    ): void {
        $destinations = Destination::query()->pluck('id', 'slug');
        $hotels = Hotel::query()->with('roomTypes')->get()->keyBy('slug');

        $treks = [
            // === EASY TO MODERATE (7) ===
            [
                'group' => 'easy-to-moderate',
                'code' => 'PP-TRK-GISHAT',
                'title' => 'Gishat to Neelam Valley Trek',
                'slug' => 'gishat-to-neelam-valley-trek',
                'old_path' => '/activity/gishat-to-neelam-valley-trek',
                'difficulty' => 'easy',
                'days' => 6,
                'dest' => 'neelum',
                'gateway_dest' => 'muzaffarabad',
                'max_alt' => 3850,
                'pkr' => 115000,
                'usd' => 415,
                'summary' => 'Scenic cross-valley trail connecting alpine pastures toward lush Neelam Valley in Azad Kashmir.',
                'description' => '<p>A rewarding Easy-to-Moderate alpine crossing linking Gishat meadows with the forested valleys, glacial streams, and traditional timber villages of Neelam Valley.</p>',
                'hotel_slug' => 'swat-pine-valley-chalet-sample',
            ],
            [
                'group' => 'easy-to-moderate',
                'code' => 'PP-TRK-KAROMBER',
                'title' => 'Karomber Lake Trek',
                'slug' => 'karomber-lake-trek',
                'old_path' => '/activity/karomber-lake-trek',
                'difficulty' => 'moderate',
                'days' => 9,
                'dest' => 'chitral',
                'gateway_dest' => 'ghizer',
                'max_alt' => 4272,
                'pkr' => 168000,
                'usd' => 605,
                'summary' => 'Journey across the Broghil Corridor between Upper Chitral and Ghizer to pristine Karomber Lake at 4,272m.',
                'description' => '<p>Explore Pakistan’s remote Wakhan-border wetlands and high alpine pastures leading to turquoise Karomber Lake, one of the highest biologically active glacial lakes in the Hindu Kush.</p>',
                'hotel_slug' => 'gilgit-riverfront-inn-sample',
            ],
            [
                'group' => 'easy-to-moderate',
                'code' => 'PP-TRK-ZANI',
                'title' => 'Zani Pass Trek',
                'slug' => 'zani-pass-trek',
                'old_path' => '/activity/zani-pass-trek',
                'difficulty' => 'moderate',
                'days' => 7,
                'dest' => 'chitral',
                'gateway_dest' => 'chitral',
                'max_alt' => 3880,
                'pkr' => 132000,
                'usd' => 475,
                'summary' => 'Panoramic Hindu Kush ridge trek in Upper Chitral with sweeping views toward Tirich Mir.',
                'description' => '<p>Crossing Zani Pass between Garam Chashma and Tirich Valley, this classic Chitral route rewards trekkers with flower-strewn summer pastures and dramatic views of Tirich Mir (7,708m).</p>',
                'hotel_slug' => 'gilgit-riverfront-inn-sample',
            ],
            [
                'group' => 'easy-to-moderate',
                'code' => 'PP-TRK-BASKOCHI',
                'title' => 'Baskochi Meadows Trek',
                'slug' => 'baskochi-meadows-trek',
                'old_path' => '/activity/baskochi-meadows-trek-hunza',
                'difficulty' => 'easy',
                'days' => 4,
                'dest' => 'hunza',
                'gateway_dest' => 'hunza',
                'max_alt' => 3300,
                'pkr' => 95000,
                'usd' => 345,
                'summary' => 'Accessible green meadow hike above Attabad Lake offering panoramic views of Passu and Hunza peaks.',
                'description' => '<p>Ideal for first-time northern hikers, the Baskochi Meadows trail climbs gently above Attabad Lake to sweeping viewpoints of Tupopdan (Passu Cones) and the Karakoram skyline.</p>',
                'hotel_slug' => 'karakoram-view-lodge-hunza-sample',
            ],
            [
                'group' => 'easy-to-moderate',
                'code' => 'PP-TRK-NANGAPARBAT',
                'title' => 'Nanga Parbat Base Camp',
                'slug' => 'nanga-parbat-base-camp',
                'old_path' => '/activity/nanga-parbat-base-camp',
                'difficulty' => 'moderate',
                'days' => 6,
                'dest' => 'astore',
                'gateway_dest' => 'gilgit',
                'max_alt' => 3967,
                'pkr' => 129000,
                'usd' => 465,
                'summary' => 'Iconic trail through Fairy Meadows and Beyal Camp to the Raikot face of Nanga Parbat (8,126m).',
                'description' => '<p>Starting from Tato and Fairy Meadows, hike through pine forests and glacial moraines to Nanga Parbat Base Camp beneath the towering ice walls of the world’s ninth-highest peak.</p>',
                'hotel_slug' => 'gilgit-riverfront-inn-sample',
            ],
            [
                'group' => 'easy-to-moderate',
                'code' => 'PP-TRK-RAKAPOSHI',
                'title' => 'Rakaposhi & Diran Base Camp Trek',
                'slug' => 'rakaposhi-diran-base-camp-trek',
                'old_path' => '/activity/rakaposhi-base-camp-trek',
                'difficulty' => 'moderate',
                'days' => 5,
                'dest' => 'nagar',
                'gateway_dest' => 'hunza',
                'max_alt' => 3500,
                'pkr' => 118000,
                'usd' => 425,
                'summary' => 'Classic Nagar Valley hike from Minapin village to Tagaphari Meadows beneath Rakaposhi and Diran.',
                'description' => '<p>Ascend from lush Minapin orchards along the Minapin Glacier to Tagaphari Base Camp, standing face-to-face with the glistening ice wall of Rakaposhi (7,788m) and Diran Peak.</p>',
                'hotel_slug' => 'karakoram-view-lodge-hunza-sample',
            ],
            [
                'group' => 'easy-to-moderate',
                'code' => 'PP-TRK-KHALTARO',
                'title' => 'Khaltaro Valley Trek',
                'slug' => 'khaltaro-valley-trek',
                'old_path' => '/activity/empire-state-building-admission',
                'difficulty' => 'moderate',
                'days' => 6,
                'dest' => 'gilgit',
                'gateway_dest' => 'gilgit',
                'max_alt' => 3900,
                'pkr' => 126000,
                'usd' => 455,
                'summary' => 'Off-the-beaten-path trek in the Haramosh range featuring 7 Waterfalls, Khun Meadows, and crystal peaks.',
                'description' => '<p>Discover Khaltaro Valley’s cascading waterfalls, alpine grazing meadows, and panoramic vistas of Haramosh and Nanga Parbat away from crowded trails.</p>',
                'hotel_slug' => 'gilgit-riverfront-inn-sample',
            ],

            // === MODERATE TO HARD (7) ===
            [
                'group' => 'moderate-to-hard',
                'code' => 'PP-TRK-KACHIKANI',
                'title' => 'Kachi Kani Pass Trek',
                'slug' => 'kachi-kani-pass-trek',
                'old_path' => '/activity/kachi-kani-pass-trek',
                'difficulty' => 'challenging',
                'days' => 10,
                'dest' => 'chitral',
                'gateway_dest' => 'swat',
                'max_alt' => 4800,
                'pkr' => 185000,
                'usd' => 665,
                'summary' => 'High-altitude Hindu Kush pass crossing (~4,800m) connecting Swat/Kalam and Chitral.',
                'description' => '<p>A demanding alpine traverse across Kachi Kani Pass (~4,800m) linking remote valleys of Swat and Chitral with dramatic glacial lakes and rugged granite ridges.</p>',
                'hotel_slug' => 'swat-pine-valley-chalet-sample',
            ],
            [
                'group' => 'moderate-to-hard',
                'code' => 'PP-TRK-DARDERILI',
                'title' => 'Darderili Pass Trek',
                'slug' => 'darderili-pass-trek',
                'old_path' => '/activity/mangrove-tunnel-kayak-eco-tour',
                'difficulty' => 'challenging',
                'days' => 9,
                'dest' => 'ghizer',
                'gateway_dest' => 'gilgit',
                'max_alt' => 4550,
                'pkr' => 176000,
                'usd' => 635,
                'summary' => 'Rugged high-altitude wilderness pass linking remote alpine valleys in northern Pakistan.',
                'description' => '<p>Built for experienced trekkers seeking untouched alpine passes, remote shepherds’ trails, and high-camp ridges above 4,500 meters.</p>',
                'hotel_slug' => 'gilgit-riverfront-inn-sample',
            ],
            [
                'group' => 'moderate-to-hard',
                'code' => 'PP-TRK-KUTWAL',
                'title' => 'Kutwal Lake Trek',
                'slug' => 'kutwal-lake-trek',
                'old_path' => '/activity/greenbar-distillery-tour-tasting-in-los-angeles',
                'difficulty' => 'challenging',
                'days' => 6,
                'dest' => 'gilgit',
                'gateway_dest' => 'gilgit',
                'max_alt' => 3750,
                'pkr' => 138000,
                'usd' => 495,
                'summary' => 'Haramosh Valley trek to turquoise Kutwal Lake beneath Haramosh and Laila Peak.',
                'description' => '<p>Follow steep mountain trails from Sassi into the dramatic amphitheater of Haramosh Valley, camping beside glacial Kutwal Lake surrounded by vertical ice walls.</p>',
                'hotel_slug' => 'gilgit-riverfront-inn-sample',
            ],
            [
                'group' => 'moderate-to-hard',
                'code' => 'PP-TRK-NANGMA',
                'title' => 'Nangma Valley Trek',
                'slug' => 'nangma-valley-trek',
                'old_path' => '/activity/three-hour-south-beach-lunch-tour',
                'difficulty' => 'challenging',
                'days' => 8,
                'dest' => 'ghanche',
                'gateway_dest' => 'skardu',
                'max_alt' => 4300,
                'pkr' => 164000,
                'usd' => 590,
                'summary' => 'Baltistan’s granite wonderland near Kanday, famous for soaring spires and Amin Brakk.',
                'description' => '<p>Trek from Kanday village into Nangma Valley, celebrated by climbers and trekkers alike for its towering granite monoliths, alpine meadows, and serene streams.</p>',
                'hotel_slug' => 'skardu-indus-vista-chalet-sample',
            ],
            [
                'group' => 'moderate-to-hard',
                'code' => 'PP-TRK-PATUNDAS',
                'title' => 'Patundas Trek',
                'slug' => 'patundas-trek',
                'old_path' => '/activity/patundas-trek-hunza-pakistan',
                'difficulty' => 'challenging',
                'days' => 8,
                'dest' => 'hunza',
                'gateway_dest' => 'hunza',
                'max_alt' => 4200,
                'pkr' => 158000,
                'usd' => 570,
                'summary' => 'High-altitude Karakoram ridge meadow above Passu & Batura Glaciers.',
                'description' => '<p>Cross the Passu Glacier to reach the windswept green plateau of Patundas (4,200m), offering 360-degree panoramas of Shispare, Ultar, Passu Sar, and Batura.</p>',
                'hotel_slug' => 'hunza-heritage-palace-retreat-sample',
            ],
            [
                'group' => 'moderate-to-hard',
                'code' => 'PP-TRK-RUSHLAKE',
                'title' => 'Rush Lake Trek',
                'slug' => 'rush-lake-trek',
                'old_path' => '/activity/rush-lake-trek-pakistan',
                'difficulty' => 'challenging',
                'days' => 7,
                'dest' => 'nagar',
                'gateway_dest' => 'hunza',
                'max_alt' => 4694,
                'pkr' => 154000,
                'usd' => 555,
                'summary' => 'Trek to Pakistan’s highest alpine lake at 4,694m with clear-day views of K2 and Spantik.',
                'description' => '<p>Traverse Hoper and Barpu glaciers in Nagar Valley to Rush Lake (4,694m), one of the highest alpine lakes in the world, framed by Spantik (Golden Peak) and Malubiting.</p>',
                'hotel_slug' => 'karakoram-view-lodge-hunza-sample',
            ],
            [
                'group' => 'moderate-to-hard',
                'code' => 'PP-TRK-THALLO',
                'title' => 'Thallo Pass Trek',
                'slug' => 'thallo-pass-trek',
                'old_path' => '/activity/thallo-pass-trek',
                'difficulty' => 'challenging',
                'days' => 8,
                'dest' => 'chitral',
                'gateway_dest' => 'swat',
                'max_alt' => 4300,
                'pkr' => 162000,
                'usd' => 585,
                'summary' => 'Scenic pass linking Upper Chitral and Kumrat Valley across lush pastures and alpine lakes.',
                'description' => '<p>Bridge Upper Chitral and Kumrat via Thallo Pass (~4,300m), passing crystal-clear glacial tarns, cedar forests, and highland summer settlements.</p>',
                'hotel_slug' => 'swat-pine-valley-chalet-sample',
            ],

            // === HARD TO TECHNICAL (4) ===
            [
                'group' => 'hard-to-technical',
                'code' => 'PP-TRK-HERAMOSH',
                'title' => 'Heramosh Pass Trek',
                'slug' => 'heramosh-pass-trek',
                'old_path' => '/activity/heramosh-pass-trek',
                'difficulty' => 'expedition',
                'days' => 12,
                'dest' => 'skardu',
                'gateway_dest' => 'gilgit',
                'max_alt' => 4800,
                'pkr' => 245000,
                'usd' => 880,
                'summary' => 'Technical glacial pass connecting Haramosh and Chogo Lungma / Arandu in Baltistan.',
                'description' => '<p>An expedition-grade crossing linking Gilgit’s Haramosh corridor with Baltistan’s Chogo Lungma glacier system, requiring rope skills, crampons, and seasoned high-altitude logistics.</p>',
                'hotel_slug' => 'skardu-indus-vista-chalet-sample',
            ],
            [
                'group' => 'hard-to-technical',
                'code' => 'PP-TRK-SHIMSHAL',
                'title' => 'Shimshal Pass Trek',
                'slug' => 'shimshal-pass-trek',
                'old_path' => '/activity/shimshal-pass-trek',
                'difficulty' => 'expedition',
                'days' => 11,
                'dest' => 'hunza',
                'gateway_dest' => 'hunza',
                'max_alt' => 4735,
                'pkr' => 225000,
                'usd' => 810,
                'summary' => 'Remote Upper Hunza expedition through dramatic gorges to Shimshal Pamir pastures (4,735m).',
                'description' => '<p>Journey into Pakistan’s legendary village of mountaineers and trek across vertiginous river gorges up to the vast Pamir yak pastures of Shimshal Pass (4,735m).</p>',
                'hotel_slug' => 'hunza-heritage-palace-retreat-sample',
            ],
            [
                'group' => 'hard-to-technical',
                'code' => 'PP-TRK-SNOWLAKE',
                'title' => 'Snow Lake and Hispar La Trek',
                'slug' => 'snow-lake-and-hispar-la-trek',
                'old_path' => '/activity/paramount-ranch-guided-horseback-tour-2',
                'difficulty' => 'expedition',
                'days' => 16,
                'dest' => 'shigar',
                'gateway_dest' => 'skardu',
                'max_alt' => 5151,
                'pkr' => 315000,
                'usd' => 1130,
                'summary' => 'Epic 120 km glacial highway linking Biafo Glacier (Baltistan) and Hispar Glacier (Nagar/Hunza) via Hispar La (5,151m).',
                'description' => '<p>One of the world’s grandest non-polar glacial expeditions. Traverse the Biafo Glacier to the vast amphitheater of Lukpe Lawo (Snow Lake), cross Hispar La (5,151m) roped up, and descend into Nagar.</p>',
                'hotel_slug' => 'skardu-indus-vista-chalet-sample',
            ],
            [
                'group' => 'hard-to-technical',
                'code' => 'PP-TRK-K2GGLA',
                'title' => 'K2 Base Camp & GGLA Trek',
                'slug' => 'k2-base-camp-and-ggla-trek',
                'old_path' => '/activity/downtown-los-angeles-food-tour',
                'difficulty' => 'expedition',
                'days' => 18,
                'dest' => 'shigar',
                'gateway_dest' => 'skardu',
                'max_alt' => 5585,
                'pkr' => 365000,
                'usd' => 1310,
                'summary' => 'The iconic Baltoro Glacier trek to Concordia & K2 Base Camp, returning over technical Gondogoro La (5,585m).',
                'description' => '<p>Follow the Baltoro Glacier past Trango Towers and Masherbrum to Concordia, visit K2 Base Camp (5,150m), and cross the technical fixed-rope pass of Gondogoro La (5,585m) into Hushe Valley.</p>',
                'hotel_slug' => 'skardu-indus-vista-chalet-sample',
            ],
        ];

        $groupedLinks = [
            'easy-to-moderate' => [],
            'moderate-to-hard' => [],
            'hard-to-technical' => [],
        ];

        foreach ($treks as $spec) {
            $destId = $destinations->get($spec['dest']) ?? $destinations->get('gilgit');
            $gatewayId = $destinations->get($spec['gateway_dest']) ?? $destId;
            $daysCount = $spec['days'];

            $itineraryDays = [];
            for ($d = 1; $d <= $daysCount; $d++) {
                $dayTitle = match (true) {
                    $d === 1 => 'Arrival & Gateway Transfer',
                    $d === 2 => 'Trailhead Drive & Acclimatization Walk',
                    $d === $daysCount => 'Return Transfer & Departure',
                    $d === (int) ceil($daysCount / 2) => "{$spec['title']} — Summit / High Point Day",
                    default => "Trek Stage {$d} — Alpine Camp Progression",
                };

                $itineraryDays[] = [
                    'day_number' => $d,
                    'title' => $dayTitle,
                    'destination_id' => $d === 1 || $d === $daysCount ? $gatewayId : $destId,
                    'meals_included' => $d === 1 ? 'Dinner' : ($d === $daysCount ? 'Breakfast' : 'Breakfast, Lunch, Dinner'),
                    'altitude_meters' => $d === (int) ceil($daysCount / 2) ? $spec['max_alt'] : null,
                    'description_html' => "<p>Day {$d} of {$spec['title']} with full Precious Pakistan mountain support crew, safety briefing, and camp/lodge logistics.</p>",
                ];
            }

            $existing = Tour::query()->where('slug', $spec['slug'])->first();

            $tour = $catalog->saveTour(null, $existing, [
                'code' => $spec['code'],
                'title' => $spec['title'],
                'slug' => $spec['slug'],
                'category' => 'trekking',
                'difficulty' => $spec['difficulty'],
                'duration_days' => $daysCount,
                'duration_nights' => $daysCount - 1,
                'min_guests' => 2,
                'max_guests' => 14,
                'booking_lead_days' => 7,
                'pickup_location' => 'Islamabad International Airport (ISB)',
                'dropoff_location' => 'Islamabad',
                'departure_cities' => ['Islamabad', 'Lahore', 'Karachi'],
                'supports_flight_option' => true,
                'pricing_model' => Tour::PRICING_PER_PERSON,
                'base_price_pkr' => number_format($spec['pkr'], 2, '.', ''),
                'base_price_usd' => number_format($spec['usd'], 2, '.', ''),
                'includes_base_accommodation' => true,
                'requires_company_vehicle' => true,
                'supports_hotel_selection' => true,
                'supports_nomad_addon' => false,
                'is_featured' => in_array($spec['slug'], ['k2-base-camp-and-ggla-trek', 'nanga-parbat-base-camp', 'rush-lake-trek', 'karomber-lake-trek'], true),
                'is_sample_content' => false,
                'summary' => $spec['summary'],
                'description_html' => $spec['description'],
                'highlights' => [
                    "Max Elevation ~{$spec['max_alt']}m",
                    'Licensed Mountain Guide & Kitchen Crew',
                    'Driver-Included Private Support Transport',
                    'Deluxe / Luxury / Premium Tier Options',
                ],
                'inclusions' => [
                    'Private driver-included ground transport',
                    'Camping gear & full-board meals on trek',
                    'Licensed mountain guide, porters & trekking permits',
                    'Gateway hotel stays per selected package tier',
                ],
                'exclusions' => [
                    'Domestic flights (optional By-Air add-on available)',
                    'Personal trekking gear & travel insurance',
                ],
                'destination_ids' => array_values(array_unique(array_filter([$destId, $gatewayId]))),
                'itinerary_days' => $itineraryDays,
                'stays' => [
                    ['destination_id' => $gatewayId, 'check_in_day' => 1, 'nights_count' => 1, 'notes' => 'Arrival gateway hotel'],
                ],
                'package_tiers' => [
                    [
                        'tier_key' => TourPackageTier::TIER_DELUXE,
                        'label' => 'Deluxe',
                        'tagline' => '3★ Gateway Hotels, Dome Tents & Group Support',
                        'price_per_person_pkr' => number_format($spec['pkr'], 2, '.', ''),
                        'price_per_person_usd' => number_format($spec['usd'], 2, '.', ''),
                        'extra_room_supplement_pkr' => '18000.00',
                        'extra_room_supplement_usd' => '65.00',
                        'flight_supplement_pkr' => '42000.00',
                        'flight_supplement_usd' => '150.00',
                        'included_vehicle_label' => 'Coaster / Grand Cabin / 4x4 Jeep (Driver Included)',
                        'sort_order' => 1,
                    ],
                    [
                        'tier_key' => TourPackageTier::TIER_LUXURY,
                        'label' => 'Luxury',
                        'tagline' => '4★ Boutique Stays, Spacious Tents & Private 4x4',
                        'price_per_person_pkr' => number_format((int) round($spec['pkr'] * 1.25), 2, '.', ''),
                        'price_per_person_usd' => number_format((int) round($spec['usd'] * 1.25), 2, '.', ''),
                        'extra_room_supplement_pkr' => '28000.00',
                        'extra_room_supplement_usd' => '100.00',
                        'flight_supplement_pkr' => '42000.00',
                        'flight_supplement_usd' => '150.00',
                        'included_vehicle_label' => 'Private 4x4 Prado / Fortuner (Driver Included)',
                        'sort_order' => 2,
                    ],
                    [
                        'tier_key' => TourPackageTier::TIER_PREMIUM,
                        'label' => 'Premium',
                        'tagline' => 'Signature Heritage Hotels, Heated Mess Tent & Land Cruiser',
                        'price_per_person_pkr' => number_format((int) round($spec['pkr'] * 1.55), 2, '.', ''),
                        'price_per_person_usd' => number_format((int) round($spec['usd'] * 1.55), 2, '.', ''),
                        'extra_room_supplement_pkr' => '42000.00',
                        'extra_room_supplement_usd' => '150.00',
                        'flight_supplement_pkr' => '42000.00',
                        'flight_supplement_usd' => '150.00',
                        'included_vehicle_label' => 'Executive 4x4 Land Cruiser (Driver Included)',
                        'sort_order' => 3,
                    ],
                ],
            ]);

            if (! $tour->isPublished()) {
                $catalog->publishTour(null, $tour);
            }

            // Assign gateway hotel for Day 1 across all 3 tiers
            $gatewayHotel = $hotels->get($spec['hotel_slug']);
            $day1 = $tour->itineraryDays()->where('day_number', 1)->first();
            if ($gatewayHotel !== null && $day1 !== null) {
                $roomTypeId = $gatewayHotel->roomTypes->first()?->id;
                foreach ([TourPackageTier::TIER_DELUXE, TourPackageTier::TIER_LUXURY, TourPackageTier::TIER_PREMIUM] as $tk) {
                    TourDayHotel::query()->updateOrCreate(
                        ['tour_itinerary_day_id' => $day1->id, 'tier_key' => $tk, 'hotel_id' => $gatewayHotel->id],
                        ['room_type_id' => $roomTypeId, 'is_primary' => true, 'sort_order' => 1, 'notes' => 'Day 1 gateway accommodation']
                    );
                }
            }

            // Register 301 redirect from legacy WordPress /activity/... URL
            UrlRedirect::query()->updateOrCreate(
                ['source_path' => $spec['old_path']],
                ['target_path' => '/tours/'.$tour->slug, 'status_code' => 301, 'reason' => 'trek_legacy_redirect', 'is_active' => true]
            );

            $groupedLinks[$spec['group']][] = [
                'label' => $spec['title'],
                'url' => '/tours/'.$tour->slug,
                'summary' => $spec['summary'],
                'badge' => "{$daysCount}D / ".($daysCount - 1).'N',
            ];
        }

        // === REPLICATE THE 3 TREK CATEGORY CMS PAGES ===
        $categoryPages = [
            [
                'slug' => 'easy-to-moderate',
                'title' => 'Easy to Moderate Treks in Pakistan',
                'badge' => 'Trek Grade: Easy to Moderate',
                'heading' => 'Easy to Moderate Treks',
                'subheading' => 'Accessible alpine meadows, glacial lakes, and iconic base camp hikes across Hunza, Nagar, Chitral, Astore, and Neelam Valley.',
                'cards' => $groupedLinks['easy-to-moderate'],
            ],
            [
                'slug' => 'moderate-to-hard',
                'title' => 'Moderate to Hard Treks in Pakistan',
                'badge' => 'Trek Grade: Moderate to Hard',
                'heading' => 'Moderate to Hard Treks',
                'subheading' => 'High-altitude Karakoram and Hindu Kush passes, granite valleys, and glacial lakes between 3,700m and 4,800m.',
                'cards' => $groupedLinks['moderate-to-hard'],
            ],
            [
                'slug' => 'hard-to-technical',
                'title' => 'Hard to Technical Expeditions in Pakistan',
                'badge' => 'Trek Grade: Hard to Technical',
                'heading' => 'Hard to Technical Treks & Expeditions',
                'subheading' => 'Expedition-grade glacier crossings, fixed-rope passes, and iconic 8,000m base camps led by seasoned Karakoram guides.',
                'cards' => $groupedLinks['hard-to-technical'],
            ],
        ];

        foreach ($categoryPages as $cp) {
            $cards = array_map(fn (array $item): array => [
                'badge' => $item['badge'],
                'title' => $item['label'],
                'body' => $item['summary'],
                'cta_label' => 'View Trek & Calculate Price',
                'cta_href' => $item['url'],
                'is_sample' => false,
            ], $cp['cards']);

            $sections = [
                [
                    'component_type' => 'hero_banner',
                    'is_visible' => true,
                    'style_preset' => 'dark',
                    'config' => [
                        'badge' => $cp['badge'],
                        'heading' => $cp['heading'],
                        'subheading' => $cp['subheading'],
                        'primary_cta_label' => 'Explore All Tours',
                        'primary_cta_href' => '/tours?category=trekking',
                        'secondary_cta_label' => 'Request Custom Trek',
                        'secondary_cta_href' => '/contact',
                    ],
                ],
                [
                    'component_type' => 'cards_grid',
                    'is_visible' => true,
                    'style_preset' => 'default',
                    'config' => [
                        'eyebrow' => 'Curated Trekking Routes',
                        'heading' => $cp['title'],
                        'subtitle' => 'Every trek includes Deluxe, Luxury, and Premium offer tiers with day-by-day itinerary details and instant price calculation.',
                        'columns' => 3,
                        'cards' => $cards,
                    ],
                ],
                [
                    'component_type' => 'cta_banner',
                    'is_visible' => true,
                    'style_preset' => 'accent',
                    'config' => [
                        'badge' => 'Private & Custom Departures',
                        'heading' => 'Planning a Custom Trekking Expedition?',
                        'body' => 'Our Karakoram and Hindu Kush expedition planners customize dates, porters, permits, and gateway hotels for private groups.',
                        'primary_cta_label' => 'Contact Our Team',
                        'primary_cta_href' => '/contact',
                        'secondary_cta_label' => 'View Company Fleet',
                        'secondary_cta_href' => '/fleet',
                    ],
                ],
            ];

            $existingPage = CmsPage::query()->where('slug', $cp['slug'])->first();
            $actor = User::query()->orderBy('id')->first();
            if ($existingPage === null) {
                $pages->createPage($actor, [
                    'title' => $cp['title'],
                    'slug' => $cp['slug'],
                    'is_homepage' => false,
                    'seo_title' => $cp['title'].' — Precious Pakistan',
                    'seo_description' => $cp['subheading'],
                ], $sections, true);
            } elseif ($actor !== null) {
                $pages->saveDraft($actor, $existingPage, [
                    'title' => $cp['title'],
                    'slug' => $cp['slug'],
                    'seo_title' => $cp['title'].' — Precious Pakistan',
                    'seo_description' => $cp['subheading'],
                ], $sections);
                $pages->publishPage($actor, $existingPage->fresh());
            }
        }

        // === UPDATE HEADER & MOBILE MENUS WITH 3-LEVEL TREKS TREE ===
        $treksMenuNode = [
            'label' => 'Treks',
            'url' => '/tours?category=trekking',
            'children' => [
                [
                    'label' => 'Easy to Moderate',
                    'url' => '/easy-to-moderate',
                    'children' => array_map(fn (array $t): array => ['label' => $t['label'], 'url' => $t['url']], $groupedLinks['easy-to-moderate']),
                ],
                [
                    'label' => 'Moderate to Hard',
                    'url' => '/moderate-to-hard',
                    'children' => array_map(fn (array $t): array => ['label' => $t['label'], 'url' => $t['url']], $groupedLinks['moderate-to-hard']),
                ],
                [
                    'label' => 'Hard to Technical',
                    'url' => '/hard-to-technical',
                    'children' => array_map(fn (array $t): array => ['label' => $t['label'], 'url' => $t['url']], $groupedLinks['hard-to-technical']),
                ],
            ],
        ];

        $destinationsMenuNode = [
            'label' => 'Destinations',
            'url' => '/destinations',
            'children' => DestinationsSubmenuSeeder::SUBMENU_ITEMS,
        ];

        $toursMenuNode = [
            'label' => 'Tours',
            'url' => '/tours',
            'children' => ToursSubmenuSeeder::SUBMENU_ITEMS,
        ];

        $navItems = [
            ['label' => 'Home', 'url' => '/'],
            $destinationsMenuNode,
            $toursMenuNode,
            $treksMenuNode,
            ['label' => 'Fleet', 'url' => '/fleet'],
            ['label' => 'Digital Nomads', 'url' => '/digital-nomads'],
            ['label' => 'About', 'url' => '/about'],
            ['label' => 'Contact', 'url' => '/contact'],
        ];

        foreach ([CmsMenu::LOCATION_HEADER => 'Primary Header', CmsMenu::LOCATION_MOBILE => 'Mobile Navigation'] as $loc => $name) {
            $menu = CmsMenu::query()->firstOrCreate(
                ['location' => $loc],
                ['name' => $name, 'is_active' => true]
            );
            $menu->items()->delete();
            $this->insertMenuTree($menu, $navItems, null);
        }

        $menus->flushAll();
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function insertMenuTree(CmsMenu $menu, array $items, ?int $parentId): void
    {
        foreach (array_values($items) as $idx => $item) {
            /** @var CmsMenuItem $created */
            $created = $menu->items()->create([
                'parent_id' => $parentId,
                'label' => $item['label'],
                'url' => $item['url'],
                'target' => '_self',
                'sort_order' => $idx,
                'is_visible' => true,
                'device_visibility' => 'all',
            ]);

            if (! empty($item['children'])) {
                $this->insertMenuTree($menu, $item['children'], $created->id);
            }
        }
    }
}
