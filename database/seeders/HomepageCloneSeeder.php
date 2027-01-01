<?php

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Models\CmsPageVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HomepageCloneSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $page = CmsPage::query()
                ->where('is_homepage', true)
                ->with(['publishedVersion.sections', 'draftVersion.sections'])
                ->firstOrFail();

            $existingHero = $page->publishedVersion?->sections?->firstWhere('component_type', 'hero_banner')
                ?? $page->draftVersion?->sections?->firstWhere('component_type', 'hero_banner');

            $heroConfig = is_array($existingHero?->config) ? $existingHero->config : [];
            $heroConfig['heading'] = $heroConfig['heading'] ?: 'Precious Pakistan';
            $heroConfig['subheading'] = $heroConfig['subheading'] ?: 'Discover Beyond Limits — Curated Northern Pakistan Tours, Alpine Treks & Chauffeur-Driven Fleet.';
            $heroConfig['badge'] = $heroConfig['badge'] ?: 'Discover Beyond Limits';
            $heroConfig['show_search_bar'] = true;

            $nextVersionNumber = ((int) $page->versions()->max('version_number')) + 1;

            $version = CmsPageVersion::query()->create([
                'page_id' => $page->id,
                'version_number' => $nextVersionNumber,
                'status' => CmsPage::STATUS_PUBLISHED,
                'meta_snapshot' => [
                    'seo_title' => $page->seo_title ?: 'Precious Pakistan — Discover Beyond Limits',
                    'seo_description' => $page->seo_description ?: 'Explore Pakistan tours, Karakoram treks, destinations, and chauffeur-driven fleet with Precious Pakistan.',
                ],
                'published_at' => now(),
            ]);

            $sections = [
                [
                    'component_type' => 'hero_banner',
                    'style_preset' => 'dark',
                    'config' => $heroConfig,
                ],
                [
                    'component_type' => 'featured_tours_grid',
                    'style_preset' => 'surface',
                    'config' => [
                        'eyebrow' => 'Curated Pakistan Journeys',
                        'heading' => 'Featured Tour Packages',
                        'subtitle' => 'Handcrafted private and small-group itineraries across Hunza, Skardu, Naran, Astore, Ghizer, and Chitral.',
                        'limit' => 10,
                        'cta_label' => 'View All Packages',
                        'cta_href' => '/tours',
                    ],
                ],
                [
                    'component_type' => 'popular_treks_grid',
                    'style_preset' => 'default',
                    'config' => [
                        'eyebrow' => 'Karakoram & Himalayan Trails',
                        'heading' => 'Popular Treks',
                        'subtitle' => 'Guided alpine expeditions from scenic meadow hikes to base camp and high-pass crossings.',
                        'limit' => 10,
                        'cta_label' => 'View All Treks',
                        'cta_href' => '/easy-to-moderate',
                    ],
                ],
                [
                    'component_type' => 'destination_grid',
                    'style_preset' => 'surface',
                    'config' => [
                        'eyebrow' => 'Explore Pakistan',
                        'heading' => 'Destinations',
                        'subtitle' => 'Discover iconic valleys, high-altitude plateaus, and heritage regions across Pakistan.',
                    ],
                ],
                [
                    'component_type' => 'vehicles_carousel',
                    'style_preset' => 'default',
                    'config' => [
                        'eyebrow' => 'Company-Managed Fleet',
                        'heading' => 'Cars Available',
                        'subtitle' => 'Mountain-ready 4x4s, SUVs, sedans, and luxury coasters with vetted company drivers included.',
                        'driver_note' => 'Professional company driver is always included in every vehicle rate — available with or without fuel.',
                    ],
                ],
                [
                    'component_type' => 'blogs_slider',
                    'style_preset' => 'surface',
                    'config' => [
                        'eyebrow' => 'Travel Journal',
                        'heading' => 'Latest Blogs & Travel Guides',
                        'subtitle' => 'First-hand mountain notes, seasonal guides, and practical Pakistan travel tips.',
                        'limit' => 10,
                        'cta_label' => 'View All Blogs',
                        'cta_href' => '/blogs',
                    ],
                ],
                [
                    'component_type' => 'traveller_feedback',
                    'style_preset' => 'default',
                    'config' => [
                        'eyebrow' => 'Verified Guest Stories',
                        'heading' => 'Traveller Feedback',
                        'subtitle' => 'Real star ratings and experiences from guests who travelled across Pakistan with our team.',
                        'limit' => 10,
                        'allow_submissions' => true,
                    ],
                ],
                [
                    'component_type' => 'awards_strip',
                    'style_preset' => 'emerald',
                    'config' => [
                        'eyebrow' => 'Trusted Across Pakistan',
                        'heading' => 'Registrations & Recognitions',
                        'subtitle' => 'Licensed, locally operated, and committed to transparent pricing and mountain safety.',
                    ],
                ],
                [
                    'component_type' => 'travel_styles_grid',
                    'style_preset' => 'surface',
                    'config' => [
                        'eyebrow' => 'Find Your Journey',
                        'heading' => 'Travel Style',
                        'subtitle' => 'Sightseeing, Cultural & Religious, Honeymoon, Group Tours, and Hiking & Trekking.',
                    ],
                ],
                [
                    'component_type' => 'offers_newsletter',
                    'style_preset' => 'default',
                    'config' => [
                        'eyebrow' => 'Exclusive Discounts',
                        'heading' => 'Get special offers, and more from Precious Pakistan',
                        'subtitle' => 'Log in or subscribe to access personalized offers and special discounts!',
                        'cta_label' => 'Subscribe',
                    ],
                ],
            ];

            foreach ($sections as $order => $sec) {
                CmsPageSection::query()->create([
                    'page_version_id' => $version->id,
                    'section_key' => $sec['component_type'].'_'.($order + 1),
                    'component_type' => $sec['component_type'],
                    'sort_order' => $order,
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => $sec['style_preset'],
                    'config' => $sec['config'],
                ]);
            }

            $page->update([
                'status' => CmsPage::STATUS_PUBLISHED,
                'published_version_id' => $version->id,
                'draft_version_id' => $version->id,
                'published_at' => now(),
            ]);
        });
    }
}
