<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Services\PageBuilderService;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Tours\Models\Tour;
use Illuminate\Database\Seeder;

class DynamicSitePagesSeeder extends Seeder
{
    public function run(): void
    {
        $builder = app(PageBuilderService::class);

        foreach ($this->pageDefinitions() as $def) {
            $slug = strtolower(trim($def['slug']));

            if (CmsPage::query()->where('slug', $slug)->exists()) {
                continue;
            }

            $builder->createPage(
                actor: null,
                pageData: [
                    'title' => $def['title'],
                    'slug' => $slug,
                    'is_homepage' => false,
                    'seo_title' => $def['seo_title'],
                    'seo_description' => $def['seo_description'],
                ],
                sections: $def['sections'],
                publishImmediately: true,
            );
        }
    }

    /**
     * @return list<array{title: string, slug: string, seo_title: string, seo_description: string, sections: list<array<string, mixed>>}>
     */
    private function pageDefinitions(): array
    {
        $pages = [
            [
                'title' => 'Pakistan Tour Packages',
                'slug' => 'tours',
                'seo_title' => 'Pakistan Tour Packages — Precious Pakistan',
                'seo_description' => 'Browse company-operated sightseeing, cultural, honeymoon, family, corporate, luxury, religious, and historical tours across Pakistan.',
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => 'Company-Operated Tour Catalog',
                            'heading' => 'Curated Pakistan Tour Packages',
                            'subheading' => 'Private, group, scenic, cultural, honeymoon, and Digital Nomad-ready tour packages operated directly by Precious Pakistan with included-driver company fleet and verified tour hotels.',
                            'primary_cta_label' => 'Explore Alpine Treks',
                            'primary_cta_href' => '/treks',
                            'secondary_cta_label' => 'Request Custom Quote',
                            'secondary_cta_href' => '/contact',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'compass',
                            'badge' => 'Tailor-Made Itineraries',
                            'heading' => 'Need a Custom Pakistan Tour for Your Group or Dates?',
                            'body' => 'Share your preferred valleys, hotel tier, and departure window. Our operations desk prepares an itemized PKR or USD itinerary within 24 hours.',
                            'primary_cta_label' => 'Design Custom Tour',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'Browse Company Fleet',
                            'secondary_cta_href' => '/fleet',
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Pakistan Treks & Expeditions',
                'slug' => 'treks',
                'seo_title' => 'Pakistan Treks & Expeditions — Precious Pakistan',
                'seo_description' => 'Explore guided Karakoram, Himalayan, and Hindu Kush treks across Pakistan — Easy to Moderate, Moderate to Hard, and Hard to Technical expeditions.',
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => 'Karakoram, Himalaya & Hindu Kush',
                            'heading' => 'Pakistan Treks & Alpine Expeditions',
                            'subheading' => 'Guided mountain treks led by licensed local expedition leaders — from scenic meadow trails to iconic base camps and high-altitude glacier passes.',
                            'primary_cta_label' => 'Browse Sightseeing Tours',
                            'primary_cta_href' => '/tours',
                            'secondary_cta_label' => 'Ask Expedition Desk',
                            'secondary_cta_href' => '/contact',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'mountain',
                            'badge' => 'Licensed Mountain Leaders',
                            'heading' => 'Planning K2 Base Camp, Gondogoro La, or Fairy Meadows?',
                            'body' => 'Every Precious Pakistan trekking departure covers porters, mess logistics, permits, and emergency liaison through local mountain teams.',
                            'primary_cta_label' => 'Consult Trek Specialist',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'View All Destinations',
                            'secondary_cta_href' => '/destinations',
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Explore Pakistan Destinations',
                'slug' => 'destinations',
                'seo_title' => 'Explore Pakistan Destinations — Precious Pakistan',
                'seo_description' => 'Browse destinations across Gilgit-Baltistan, Azad Jammu & Kashmir, Khyber Pakhtunkhwa, Punjab, Sindh, Balochistan, and Islamabad Capital Territory.',
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => 'All-Pakistan Geographic Explorer',
                            'heading' => 'Destinations Across Every Region of Pakistan',
                            'subheading' => 'Filter curated destinations across Punjab, Sindh, Khyber Pakhtunkhwa, Balochistan, Gilgit-Baltistan, Azad Jammu & Kashmir, and Islamabad Capital Territory.',
                            'primary_cta_label' => 'Browse Tours',
                            'primary_cta_href' => '/tours',
                            'secondary_cta_label' => 'Plan Custom Route',
                            'secondary_cta_href' => '/contact',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'map-pin',
                            'badge' => 'Multi-Valley Logistics',
                            'heading' => 'Combine Multiple Regions Into One Seamless Route',
                            'body' => 'Connect Hunza, Skardu, Astore, or Swat with company-operated 4x4 SUVs and handpicked stays along the way.',
                            'primary_cta_label' => 'Request Route Plan',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'Check Vehicles',
                            'secondary_cta_href' => '/fleet',
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Company Fleet & Car Rentals',
                'slug' => 'fleet',
                'seo_title' => 'Company Fleet & Driver-Included Vehicles — Precious Pakistan',
                'seo_description' => 'Browse and book Precious Pakistan company-managed 4x4 SUVs, vans, sedans, and coasters with drivers always included and transparent seasonal with-fuel or without-fuel rates.',
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => 'Driver Always Included — Zero Extra Driver Fee',
                            'heading' => 'Company-Managed Pakistan Fleet & Car Rentals',
                            'subheading' => 'Book any Precious Pakistan vehicle directly for your itinerary or mountain transfer. Every rate includes a professional company driver; choose transparently between with-fuel and without-fuel seasonal daily pricing.',
                            'primary_cta_label' => 'Custom Fleet Quote',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'Explore Tours',
                            'secondary_cta_href' => '/tours',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'car',
                            'badge' => 'Experienced Mountain Drivers',
                            'heading' => 'Need Multi-Vehicle Logistics for a Corporate or Family Group?',
                            'body' => 'Pair Prado 4x4s, Hiace Grand Cabins, or Toyota Coasters with custom pickup points in Islamabad, Gilgit, Skardu, or Lahore.',
                            'primary_cta_label' => 'Contact Dispatch Desk',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'View Corporate Tours',
                            'secondary_cta_href' => '/corporate-tours',
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Digital Nomad Workspaces in Pakistan',
                'slug' => 'digital-nomads',
                'seo_title' => 'Digital Nomad Tour Add-Ons — Precious Pakistan',
                'seo_description' => 'Attach coworking desks, meeting rooms, and transparently disclosed backup-power workspaces to eligible Precious Pakistan tours.',
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => 'Tour Add-On Only — Standalone Workspace Checkout Disabled',
                            'heading' => 'Digital Nomad Workspaces in Pakistan',
                            'subheading' => 'Combine guided northern expeditions with reserved coworking desks, private offices, or meeting rooms — always with honest power-backup and ISP disclosures.',
                            'primary_cta_label' => 'Explore Eligible Tours',
                            'primary_cta_href' => '/tours?nomad=1',
                            'secondary_cta_label' => 'Request Remote Work Stay',
                            'secondary_cta_href' => '/contact',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'wifi',
                            'badge' => 'Work-From-Mountains Logistics',
                            'heading' => 'Need Dedicated Backup Power & Tested Bandwidth?',
                            'body' => 'Ask our operations team for current valley ISP uptime benchmarks, inverter/solar hours, and team cabin layouts before booking.',
                            'primary_cta_label' => 'Talk to Operations',
                            'primary_cta_href' => '/contact',
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Pakistan Travel Blogs',
                'slug' => 'blogs',
                'seo_title' => 'Pakistan Travel Blogs & Field Guides — Precious Pakistan',
                'seo_description' => 'Read travel guides, seasonal Hunza & Skardu calendars, trekking tips, and Karakoram road-trip stories from Precious Pakistan.',
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => 'Journal & Travel Stories',
                            'heading' => 'Pakistan Travel Blogs & Field Guides',
                            'subheading' => 'First-hand mountain notes, seasonal blossom and autumn calendars, trekking checklists, and road-trip routes written by Precious Pakistan tour managers.',
                            'primary_cta_label' => 'Explore Tours',
                            'primary_cta_href' => '/tours',
                            'secondary_cta_label' => 'Plan Custom Trip',
                            'secondary_cta_href' => '/contact',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'compass',
                            'badge' => 'Turn Inspiration Into an Itinerary',
                            'heading' => 'Ready to Experience These Valleys in Person?',
                            'body' => 'Share the destinations from our journal that caught your eye and our operations team will prepare an itemized PKR or USD itinerary.',
                            'primary_cta_label' => 'Request Custom Quote',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'Browse Tour Packages',
                            'secondary_cta_href' => '/tours',
                        ],
                    ],
                ],
            ],
        ];

        // 5 Tours submenu category pages
        foreach (Tour::CATEGORY_LANDING_PAGES as $catSlug => $meta) {
            $pages[] = [
                'title' => $meta['label'],
                'slug' => $catSlug,
                'seo_title' => $meta['seo_title'],
                'seo_description' => $meta['seo_description'],
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => $meta['badge'],
                            'heading' => $meta['heading'],
                            'subheading' => $meta['intro'],
                            'primary_cta_label' => 'Request Custom '.$meta['label'],
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'Browse All Tours',
                            'secondary_cta_href' => '/tours',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'sparkles',
                            'badge' => $meta['label'].' Specialists',
                            'heading' => 'Customize Any '.$meta['label'].' Itinerary',
                            'body' => 'Adjust hotel standards, private vehicle class, pickup airport, or meal plan to fit your exact travel party.',
                            'primary_cta_label' => 'Customize Itinerary',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'Explore Treks',
                            'secondary_cta_href' => '/treks',
                        ],
                    ],
                ],
            ];
        }

        // 8 Destination submenu root pages
        $destinationTitles = [
            'skardu' => 'Skardu',
            'astore' => 'Astore Valley',
            'hunza' => 'Hunza Valley',
            'fairy-meadows' => 'Fairy Meadows',
            'chitral' => 'Chitral Valley',
            'neelam-valley' => 'Neelum Valley',
            'naran-kaghan' => 'Naran / Kaghan',
            'sawat-valley-kalam' => 'Swat Valley / Kalam',
        ];

        foreach (Destination::ROOT_SLUG_ALIASES as $rootSlug => $canonicalSlug) {
            $dest = Destination::query()
                ->with('region')
                ->where('slug', $canonicalSlug)
                ->orWhere('slug', $rootSlug)
                ->first();

            $name = $dest?->name ?: ($destinationTitles[$rootSlug] ?? ucwords(str_replace('-', ' ', $rootSlug)));
            $regionName = $dest?->region?->name ?: 'Pakistan';
            $badge = $regionName.(filled($dest?->best_season) ? ' • Best Season: '.$dest->best_season : '');
            $subheading = $dest?->tagline ?: $dest?->summary ?: "Explore attractions, travel logistics, interactive maps, and guided tour packages in {$name}, {$regionName}.";
            $seoTitle = $dest?->seo_title ?: "{$name} Tour Packages & Travel Guide — Precious Pakistan";
            $seoDescription = $dest?->seo_description ?: $subheading;

            $pages[] = [
                'title' => $name,
                'slug' => $rootSlug,
                'seo_title' => $seoTitle,
                'seo_description' => $seoDescription,
                'sections' => [
                    [
                        'component_type' => 'hero_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'badge' => $badge,
                            'heading' => $name,
                            'subheading' => $subheading,
                            'primary_cta_label' => 'Request '.$name.' Tour Quote',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'All Destinations',
                            'secondary_cta_href' => '/destinations',
                            'show_search_bar' => false,
                        ],
                    ],
                    [
                        'component_type' => 'live_catalog',
                        'style_preset' => 'default',
                        'config' => [
                            'catalog_source' => 'auto',
                        ],
                    ],
                    [
                        'component_type' => 'cta_banner',
                        'style_preset' => 'dark',
                        'config' => [
                            'icon' => 'map-pin',
                            'badge' => $name.' Logistics',
                            'heading' => 'Ready to Plan Your Journey to '.$name.'?',
                            'body' => 'Pair verified mountain stays with a company-operated 4x4 SUV or private tour package tailored to your dates.',
                            'primary_cta_label' => 'Plan '.$name.' Trip',
                            'primary_cta_href' => '/contact',
                            'secondary_cta_label' => 'Browse Vehicles',
                            'secondary_cta_href' => '/fleet',
                        ],
                    ],
                ],
            ];
        }

        return $pages;
    }
}
