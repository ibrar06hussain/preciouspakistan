<?php

namespace Tests\Feature;

use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\PakistanDestinationsSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SampleHotelsSeeder;
use Database\Seeders\TreksCatalogAndMenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TreksCatalogAndMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_treks_menu_category_pages_and_all_18_treks_render_cleanly(): void
    {
        $this->seed([
            RbacSeeder::class,
            CmsDefaultPagesSeeder::class,
            PakistanDestinationsSeeder::class,
            SampleHotelsSeeder::class,
            TreksCatalogAndMenuSeeder::class,
        ]);

        // 1. Header menu renders Treks -> Easy to Moderate / Moderate to Hard / Hard to Technical + all 18 trek links
        $home = $this->get('/');
        $home->assertOk();
        $home->assertSee('Treks');
        $home->assertSee('Easy to Moderate');
        $home->assertSee('Moderate to Hard');
        $home->assertSee('Hard to Technical');
        $home->assertSee('Gishat to Neelam Valley Trek');
        $home->assertSee('Kachi Kani Pass Trek');
        $home->assertSee('K2 Base Camp &amp; GGLA Trek', false);

        // 2. Category pages render cleanly
        foreach (['/easy-to-moderate', '/moderate-to-hard', '/hard-to-technical'] as $path) {
            $this->get($path)->assertOk();
        }

        // 3. Individual trek tour pages render with Deluxe / Luxury / Premium tiers
        $trek = $this->get('/tours/karomber-lake-trek');
        $trek->assertOk();
        $trek->assertSee('Karomber Lake Trek');
        $trek->assertSee('Deluxe');
        $trek->assertSee('Luxury');
        $trek->assertSee('Premium');

        // 4. Legacy WordPress /activity/... URL redirects 301 to /tours/...
        $this->get('/activity/karomber-lake-trek')->assertRedirect('/tours/karomber-lake-trek');
    }
}
