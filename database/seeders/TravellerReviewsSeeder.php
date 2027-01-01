<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Models\CmsPageVersion;
use App\Modules\Cms\Services\PageRendererService;
use App\Modules\Communications\Models\TravellerReview;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TravellerReviewsSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSampleReviews();
        $this->insertTravellerFeedbackSectionOnHomepage();
    }

    private function seedSampleReviews(): void
    {
        $reviews = [
            [
                'traveler_name' => 'Sarah & James Thornton',
                'traveler_origin' => 'London, United Kingdom',
                'trip_name' => '10-Day Hunza & Attabad Autumn Tour',
                'rating' => 5,
                'feedback' => 'Everything ran like clockwork from Islamabad pickup to Passu Cones. Our Prado driver knew every mountain pass by heart, and the heritage stays in Karimabad exceeded our expectations.',
                'status' => TravellerReview::STATUS_APPROVED,
                'is_featured' => true,
                'is_sample_content' => true,
                'reviewed_at' => now()->subDays(18),
            ],
            [
                'traveler_name' => 'Dr. Kamran Siddiqui',
                'traveler_origin' => 'Karachi, Pakistan',
                'trip_name' => '7-Day Family Skardu & Shigar Holiday',
                'rating' => 5,
                'feedback' => 'Travelled with elderly parents and two kids—Precious Pakistan paced the itinerary thoughtfully, verified every family room ahead of arrival, and gave us a completely transparent PKR invoice.',
                'status' => TravellerReview::STATUS_APPROVED,
                'is_featured' => true,
                'is_sample_content' => true,
                'reviewed_at' => now()->subDays(14),
            ],
            [
                'traveler_name' => 'Elena Morales',
                'traveler_origin' => 'Madrid, Spain',
                'trip_name' => 'Fairy Meadows & Nanga Parbat Base Camp Trek',
                'rating' => 5,
                'feedback' => 'Our licensed mountain leader kept our group safe, acclimatized, and smiling the entire trail. Waking up to Nanga Parbat glowing at sunrise is a memory I will carry forever.',
                'status' => TravellerReview::STATUS_APPROVED,
                'is_featured' => true,
                'is_sample_content' => true,
                'reviewed_at' => now()->subDays(11),
            ],
            [
                'traveler_name' => 'Tariq Al-Mansoor',
                'traveler_origin' => 'Dubai, UAE',
                'trip_name' => 'Luxury Swat, Kalam & Malam Jabba Escape',
                'rating' => 5,
                'feedback' => 'Spotless 4x4 SUV, punctual chauffeur, and handpicked riverside resorts. Zero hidden charges and fast WhatsApp coordination throughout the trip.',
                'status' => TravellerReview::STATUS_APPROVED,
                'is_featured' => false,
                'is_sample_content' => true,
                'reviewed_at' => now()->subDays(8),
            ],
            [
                'traveler_name' => 'Daniel & Mei Lin',
                'traveler_origin' => 'Singapore',
                'trip_name' => 'Karakoram Highway Overland Expedition',
                'rating' => 4,
                'feedback' => 'Incredible scenery from Naran to Khunjerab Pass. One mountain road had brief landslide clearing, and the operations desk immediately adjusted our overnight stop without stress.',
                'status' => TravellerReview::STATUS_APPROVED,
                'is_featured' => false,
                'is_sample_content' => true,
                'reviewed_at' => now()->subDays(5),
            ],
            [
                'traveler_name' => 'Hina & Usman Qureshi',
                'traveler_origin' => 'Toronto, Canada',
                'trip_name' => 'Chitral, Kalash Valley & Heritage Circuit',
                'rating' => 5,
                'feedback' => 'Respectful local guiding in Kalash Valley and deeply knowledgeable historians in Taxila and Lahore. Best organized trip we have taken in Pakistan.',
                'status' => TravellerReview::STATUS_APPROVED,
                'is_featured' => false,
                'is_sample_content' => true,
                'reviewed_at' => now()->subDays(2),
            ],
        ];

        foreach ($reviews as $review) {
            TravellerReview::query()->firstOrCreate(
                [
                    'traveler_name' => $review['traveler_name'],
                    'trip_name' => $review['trip_name'],
                ],
                $review
            );
        }
    }

    private function insertTravellerFeedbackSectionOnHomepage(): void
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

                if ($version->sections->contains('component_type', 'traveller_feedback')) {
                    continue;
                }

                $sections = $version->sections->sortBy('sort_order')->values();
                $blogsIndex = $sections->search(fn (CmsPageSection $s): bool => $s->component_type === 'blogs_slider');
                $awardsIndex = $sections->search(fn (CmsPageSection $s): bool => $s->component_type === 'awards_strip');

                if ($blogsIndex !== false) {
                    $insertPosition = (int) $blogsIndex + 1;
                } elseif ($awardsIndex !== false) {
                    $insertPosition = (int) $awardsIndex;
                } else {
                    $insertPosition = $sections->count();
                }

                foreach ($sections as $idx => $sec) {
                    $newOrder = $idx >= $insertPosition ? $idx + 1 : $idx;
                    if ((int) $sec->sort_order !== $newOrder) {
                        $sec->forceFill(['sort_order' => $newOrder])->save();
                    }
                }

                $version->sections()->create([
                    'section_key' => 'sec_'.Str::lower(Str::random(10)),
                    'component_type' => 'traveller_feedback',
                    'sort_order' => $insertPosition,
                    'is_visible' => true,
                    'device_visibility' => 'all',
                    'style_preset' => 'default',
                    'config' => [
                        'eyebrow' => 'Verified Guest Stories',
                        'heading' => 'Traveller Feedback',
                        'subtitle' => 'Real star ratings and experiences from guests who travelled across Pakistan with our team.',
                        'limit' => 10,
                        'allow_submissions' => true,
                    ],
                ]);
            }
        });

        app(PageRendererService::class)->invalidatePage($homepage);
    }
}
