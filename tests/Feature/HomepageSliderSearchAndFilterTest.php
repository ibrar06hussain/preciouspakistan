<?php

namespace Tests\Feature;

use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\PakistanDestinationsSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SampleFleetSeeder;
use Database\Seeders\SampleToursSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageSliderSearchAndFilterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->seed(PakistanDestinationsSeeder::class);
        $this->seed(SampleToursSeeder::class);
        $this->seed(SampleFleetSeeder::class);
        $this->seed(CmsDefaultPagesSeeder::class);
    }

    public function test_homepage_renders_hero_slider_multi_service_search_bar_and_live_tour_filters(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Precious Pakistan')
            ->assertSee('/images/hero/hunza-karakoram.svg')
            ->assertSee('/images/hero/skardu-attabad.svg')
            ->assertSee('Tours &amp; Treks', false)
            ->assertSee('Cars Rental')
            ->assertSee('Search Tours')
            ->assertSee('Search Cars')
            ->assertSee('All Styles')
            ->assertSee('Digital Nomad Ready')
            ->assertSee('Hunza, Attabad');
    }

    public function test_hero_search_targets_filter_tours_and_fleet_cleanly(): void
    {
        $this->get('/tours?region=gilgit-baltistan&category=sightseeing&guests=2')
            ->assertOk()
            ->assertSee('Hunza');

        $this->get('/fleet?passengers=4&fuel_mode=with_fuel')
            ->assertOk()
            ->assertSee('Toyota Land Cruiser Prado');
    }
}
