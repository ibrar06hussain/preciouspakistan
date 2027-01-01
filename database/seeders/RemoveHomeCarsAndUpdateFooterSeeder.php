<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsMenuItem;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageVersion;
use App\Modules\Cms\Services\MenuService;
use App\Modules\Cms\Services\PageRendererService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RemoveHomeCarsAndUpdateFooterSeeder extends Seeder
{
    public function run(): void
    {
        $this->removeCarsSectionFromHomepage();
        $this->ensureFleetLinkInFooter();
    }

    private function removeCarsSectionFromHomepage(): void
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

                $deleted = $version->sections()
                    ->whereIn('component_type', ['vehicles_carousel', 'stories_guides'])
                    ->delete();

                if ($deleted > 0) {
                    $remaining = $version->sections()->orderBy('sort_order')->get();
                    foreach ($remaining as $idx => $sec) {
                        if ((int) $sec->sort_order !== $idx) {
                            $sec->forceFill(['sort_order' => $idx])->save();
                        }
                    }
                }
            }
        });

        app(PageRendererService::class)->invalidatePage($homepage);
    }

    private function ensureFleetLinkInFooter(): void
    {
        DB::transaction(function (): void {
            $footerMenu = CmsMenu::query()->firstOrCreate(
                ['location' => CmsMenu::LOCATION_FOOTER_PRIMARY],
                ['name' => 'Footer Explore Links', 'is_active' => true]
            );

            $fleetItem = CmsMenuItem::query()
                ->where('menu_id', $footerMenu->id)
                ->whereNull('parent_id')
                ->where(function ($q): void {
                    $q->whereIn('url', ['/fleet', '/#fleet'])
                        ->orWhereRaw('LOWER(label) LIKE ?', ['%fleet%']);
                })
                ->orderBy('sort_order')
                ->first();

            if ($fleetItem !== null) {
                $fleetItem->update([
                    'label' => 'Company Fleet & Cars',
                    'url' => '/fleet',
                    'target' => '_self',
                    'is_visible' => true,
                    'device_visibility' => 'all',
                ]);
            } else {
                $maxSort = (int) CmsMenuItem::query()
                    ->where('menu_id', $footerMenu->id)
                    ->whereNull('parent_id')
                    ->max('sort_order');

                CmsMenuItem::query()->create([
                    'menu_id' => $footerMenu->id,
                    'parent_id' => null,
                    'label' => 'Company Fleet & Cars',
                    'url' => '/fleet',
                    'target' => '_self',
                    'sort_order' => $maxSort + 1,
                    'is_visible' => true,
                    'device_visibility' => 'all',
                ]);
            }
        });

        app(MenuService::class)->flushAll();
    }
}
