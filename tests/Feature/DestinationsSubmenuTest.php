<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Cms\Services\MenuService;
use Database\Seeders\DestinationsSubmenuSeeder;
use Database\Seeders\PakistanDestinationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestinationsSubmenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_destinations_submenu_seeder_is_idempotent_and_all_root_destination_urls_resolve(): void
    {
        $this->seed(PakistanDestinationsSeeder::class);
        $this->seed(DestinationsSubmenuSeeder::class);
        $this->seed(DestinationsSubmenuSeeder::class);

        $menuService = app(MenuService::class);

        $expectedLabels = [
            'Skardu',
            'Astore',
            'Hunza',
            'Fairy Meadows',
            'Chitral',
            'Neelum Valley',
            'Naran / Kaghan',
            'Swat Valley / Kalam',
        ];
        $expectedUrls = [
            '/skardu',
            '/astore',
            '/hunza',
            '/fairy-meadows',
            '/chitral',
            '/neelam-valley',
            '/naran-kaghan',
            '/sawat-valley-kalam',
        ];

        foreach (['header', 'mobile'] as $location) {
            $tree = $menuService->getItemsForLocation($location);
            $destNode = collect($tree)->firstWhere('label', 'Destinations');
            $this->assertNotNull($destNode, "Missing Destinations parent in {$location} menu.");

            $children = $destNode['children'] ?? [];
            $this->assertCount(8, $children);
            $this->assertSame($expectedLabels, array_column($children, 'label'));
            $this->assertSame($expectedUrls, array_column($children, 'url'));
        }

        $rootAssertions = [
            '/skardu' => 'Skardu',
            '/astore' => 'Astore',
            '/hunza' => 'Hunza',
            '/fairy-meadows' => 'Fairy Meadows',
            '/chitral' => 'Chitral',
            '/neelam-valley' => 'Neelum',
            '/naran-kaghan' => 'Naran',
            '/sawat-valley-kalam' => 'Swat',
        ];

        foreach ($rootAssertions as $url => $headingText) {
            $this->get($url)
                ->assertOk()
                ->assertSee($headingText)
                ->assertSee('Attractions &amp; Nearby Highlights', false)
                ->assertSee('Related Tours');
        }

        $this->get('/destinations/fairy-meadows')
            ->assertOk()
            ->assertSee('Fairy Meadows')
            ->assertSee('Beyal Camp &amp; Nanga Parbat Viewpoint', false);

        $navResponse = $this->get('/destinations');
        $navResponse->assertOk();
        foreach ($expectedLabels as $label) {
            $navResponse->assertSee($label);
        }
        foreach ($expectedUrls as $url) {
            $navResponse->assertSee($url);
        }
    }
}
