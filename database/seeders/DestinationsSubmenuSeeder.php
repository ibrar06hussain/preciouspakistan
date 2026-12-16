<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsMenuItem;
use App\Modules\Cms\Services\MenuService;
use App\Modules\Destinations\Models\Attraction;
use App\Modules\Destinations\Models\Country;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Destinations\Models\District;
use App\Modules\Destinations\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DestinationsSubmenuSeeder extends Seeder
{
    /**
     * @var list<array{label: string, url: string}>
     */
    public const SUBMENU_ITEMS = [
        ['label' => 'Skardu', 'url' => '/skardu'],
        ['label' => 'Astore', 'url' => '/astore'],
        ['label' => 'Hunza', 'url' => '/hunza'],
        ['label' => 'Fairy Meadows', 'url' => '/fairy-meadows'],
        ['label' => 'Chitral', 'url' => '/chitral'],
        ['label' => 'Neelum Valley', 'url' => '/neelam-valley'],
        ['label' => 'Naran / Kaghan', 'url' => '/naran-kaghan'],
        ['label' => 'Swat Valley / Kalam', 'url' => '/sawat-valley-kalam'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            $this->ensureFairyMeadowsExists();

            foreach ([CmsMenu::LOCATION_HEADER => 'Primary Header', CmsMenu::LOCATION_MOBILE => 'Mobile Navigation'] as $location => $defaultName) {
                $menu = CmsMenu::query()->firstOrCreate(
                    ['location' => $location],
                    ['name' => $defaultName, 'is_active' => true]
                );

                $destinationsParent = CmsMenuItem::query()
                    ->where('menu_id', $menu->id)
                    ->whereNull('parent_id')
                    ->where(function ($q): void {
                        $q->whereRaw('LOWER(label) = ?', ['destinations'])
                            ->orWhere('url', '/destinations');
                    })
                    ->orderBy('sort_order')
                    ->first();

                if ($destinationsParent === null) {
                    $maxSort = (int) CmsMenuItem::query()
                        ->where('menu_id', $menu->id)
                        ->whereNull('parent_id')
                        ->max('sort_order');

                    $destinationsParent = CmsMenuItem::query()->create([
                        'menu_id' => $menu->id,
                        'parent_id' => null,
                        'label' => 'Destinations',
                        'url' => '/destinations',
                        'target' => '_self',
                        'sort_order' => $maxSort + 1,
                        'is_visible' => true,
                        'device_visibility' => 'all',
                    ]);
                }

                $existingChildren = CmsMenuItem::query()
                    ->where('menu_id', $menu->id)
                    ->where('parent_id', $destinationsParent->id)
                    ->get();

                foreach (self::SUBMENU_ITEMS as $index => $subItem) {
                    $match = $existingChildren->first(function (CmsMenuItem $child) use ($subItem): bool {
                        return strtolower(trim($child->url)) === strtolower($subItem['url'])
                            || strtolower(trim($child->label)) === strtolower($subItem['label']);
                    });

                    if ($match !== null) {
                        $match->update([
                            'label' => $subItem['label'],
                            'url' => $subItem['url'],
                            'target' => '_self',
                            'sort_order' => $index,
                            'is_visible' => true,
                            'device_visibility' => 'all',
                        ]);
                    } else {
                        CmsMenuItem::query()->create([
                            'menu_id' => $menu->id,
                            'parent_id' => $destinationsParent->id,
                            'label' => $subItem['label'],
                            'url' => $subItem['url'],
                            'target' => '_self',
                            'sort_order' => $index,
                            'is_visible' => true,
                            'device_visibility' => 'all',
                        ]);
                    }
                }
            }
        });

        app(MenuService::class)->flushAll();
    }

    private function ensureFairyMeadowsExists(): void
    {
        $pakistan = Country::query()->firstOrCreate(
            ['iso_code' => 'PK'],
            [
                'name' => 'Pakistan',
                'slug' => 'pakistan',
                'is_active' => true,
            ]
        );

        $gb = Region::query()->firstOrCreate(
            ['slug' => 'gilgit-baltistan'],
            [
                'country_id' => $pakistan->id,
                'name' => 'Gilgit-Baltistan',
                'region_type' => 'autonomous_territory',
                'tagline' => 'Meeting Point of the Karakoram, Himalayas & Hindu Kush',
                'summary' => 'Home to K2, Nanga Parbat, turquoise glacial lakes, ancient forts, and high-altitude Silk Road valleys.',
                'latitude' => 35.8026,
                'longitude' => 74.9832,
                'default_zoom' => 7,
                'is_active' => true,
                'sort_order' => 1,
                'seo_title' => 'Gilgit-Baltistan Tours & Destinations — Precious Pakistan',
                'seo_description' => 'Explore Hunza, Skardu, Astore, Fairy Meadows, and Karakoram destinations.',
            ]
        );

        $diamer = District::query()->firstOrCreate(
            ['slug' => 'gilgit-baltistan-diamer'],
            [
                'region_id' => $gb->id,
                'name' => 'Diamer',
                'latitude' => 35.3879,
                'longitude' => 74.5784,
                'is_active' => true,
                'is_sample_subset' => true,
            ]
        );

        $summary = 'Breathtaking alpine grassland and pine sanctuary sitting directly below the towering Rakhiot Face of Nanga Parbat (8,126 m).';

        $fairyMeadows = Destination::query()->firstOrCreate(
            ['slug' => 'fairy-meadows'],
            [
                'region_id' => $gb->id,
                'district_id' => $diamer->id,
                'name' => 'Fairy Meadows',
                'tagline' => $gb->name.' • May–Oct',
                'summary' => $summary,
                'description_html' => '<p>'.e($summary).'</p>',
                'elevation_meters' => 3300,
                'best_season' => 'May–Oct',
                'latitude' => 35.3879,
                'longitude' => 74.5784,
                'is_featured' => true,
                'is_active' => true,
                'is_sample_content' => true,
                'seo_title' => 'Fairy Meadows Travel Guide & Tours — Precious Pakistan',
                'seo_description' => $summary,
            ]
        );

        Attraction::query()->firstOrCreate(
            ['slug' => 'beyal-camp-nanga-parbat'],
            [
                'destination_id' => $fairyMeadows->id,
                'name' => 'Beyal Camp & Nanga Parbat Viewpoint',
                'category' => 'valley',
                'summary' => 'Iconic high-alpine forest camp above Fairy Meadows with uninterrupted panoramas of Nanga Parbat’s glaciers.',
                'latitude' => 35.3636,
                'longitude' => 74.5792,
                'is_active' => true,
                'is_sample_content' => true,
                'seo_title' => 'Beyal Camp & Nanga Parbat Viewpoint — Fairy Meadows, Pakistan',
                'seo_description' => 'Alpine viewpoint above Fairy Meadows facing Nanga Parbat.',
            ]
        );
    }
}
