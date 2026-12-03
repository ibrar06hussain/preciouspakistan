<?php

namespace Tests\Feature;

use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Models\TourPackageTier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToursAndTreksSeparationTest extends TestCase
{
    use RefreshDatabase;

    public function test_tours_index_excludes_treks_and_treks_index_shows_only_treks(): void
    {
        $tour = Tour::query()->create([
            'code' => 'PP-TOUR-TEST-01',
            'title' => 'Hunza Scenic Valley Tour',
            'slug' => 'hunza-scenic-valley-tour',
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
            'summary' => 'Scenic Hunza valley tour with hotel options.',
            'description_html' => '<p>Scenic tour overview.</p>',
            'pricing_model' => Tour::PRICING_PER_PERSON,
            'base_price_pkr' => 85000,
            'base_price_usd' => 310,
        ]);

        TourPackageTier::query()->create([
            'tour_id' => $tour->id,
            'tier_key' => 'deluxe',
            'label' => 'Deluxe',
            'price_per_person_pkr' => 85000,
            'price_per_person_usd' => 310,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $trek = Tour::query()->create([
            'code' => 'TRK-TEST-01',
            'title' => 'Patundas Glacier Trek',
            'slug' => 'patundas-glacier-trek',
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
            'trek_grade' => 'moderate_to_hard',
            'max_altitude' => '4,200m',
            'best_season' => 'June – September',
            'summary' => 'Guided high-meadow glacier trek.',
            'description_html' => '<p>Patundas trek overview.</p>',
            'pricing_model' => Tour::PRICING_CUSTOM_QUOTE,
        ]);

        $this->get('/tours')
            ->assertOk()
            ->assertSee('Hunza Scenic Valley Tour')
            ->assertDontSee('Patundas Glacier Trek');

        $this->get('/treks')
            ->assertOk()
            ->assertSee('Patundas Glacier Trek')
            ->assertDontSee('Hunza Scenic Valley Tour');

        $this->get('/tours/'.$tour->slug)
            ->assertOk()
            ->assertSee('Choose Your Package Tier')
            ->assertSee('Deluxe');

        $this->get('/treks/'.$trek->slug)
            ->assertOk()
            ->assertSee('Trek Quick Facts')
            ->assertSee('Request Custom Trek Quote')
            ->assertDontSee('Choose Your Package Tier');

        $this->get('/tours/'.$trek->slug)
            ->assertRedirect('/treks/'.$trek->slug);

        $this->get('/treks/'.$tour->slug)
            ->assertRedirect('/tours/'.$tour->slug);
    }
}
