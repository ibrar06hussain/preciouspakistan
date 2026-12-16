<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsMenuItem;
use App\Modules\Cms\Services\MenuService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ToursSubmenuSeeder extends Seeder
{
    /**
     * @var list<array{label: string, url: string}>
     */
    public const SUBMENU_ITEMS = [
        ['label' => 'Family Tour', 'url' => '/family-tour'],
        ['label' => 'Corporate Tours', 'url' => '/corporate-tours'],
        ['label' => 'Luxury Tours', 'url' => '/luxury-tours'],
        ['label' => 'Religious Tours', 'url' => '/religious-tours'],
        ['label' => 'Historical Tours', 'url' => '/historical-tours'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach ([CmsMenu::LOCATION_HEADER => 'Primary Header', CmsMenu::LOCATION_MOBILE => 'Mobile Navigation'] as $location => $defaultName) {
                $menu = CmsMenu::query()->firstOrCreate(
                    ['location' => $location],
                    ['name' => $defaultName, 'is_active' => true]
                );

                $toursParent = CmsMenuItem::query()
                    ->where('menu_id', $menu->id)
                    ->whereNull('parent_id')
                    ->where(function ($q): void {
                        $q->whereRaw('LOWER(label) = ?', ['tours'])
                            ->orWhere('url', '/tours');
                    })
                    ->orderBy('sort_order')
                    ->first();

                if ($toursParent === null) {
                    $maxSort = (int) CmsMenuItem::query()
                        ->where('menu_id', $menu->id)
                        ->whereNull('parent_id')
                        ->max('sort_order');

                    $toursParent = CmsMenuItem::query()->create([
                        'menu_id' => $menu->id,
                        'parent_id' => null,
                        'label' => 'Tours',
                        'url' => '/tours',
                        'target' => '_self',
                        'sort_order' => $maxSort + 1,
                        'is_visible' => true,
                        'device_visibility' => 'all',
                    ]);
                }

                $existingChildren = CmsMenuItem::query()
                    ->where('menu_id', $menu->id)
                    ->where('parent_id', $toursParent->id)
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
                            'parent_id' => $toursParent->id,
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
}
