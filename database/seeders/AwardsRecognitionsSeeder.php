<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Cms\Models\AwardRecognition;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Models\CmsPageVersion;
use App\Modules\Cms\Services\PageRendererService;
use Illuminate\Database\Seeder;

class AwardsRecognitionsSeeder extends Seeder
{
    public function run(): void
    {
        if (AwardRecognition::query()->count() === 0) {
            $defaults = [
                ['title' => 'DTS Licensed Operator', 'subtitle' => 'Department of Tourist Services Pakistan', 'icon' => 'badge-check'],
                ['title' => 'Alpine Expedition Safety', 'subtitle' => 'Certified Local Mountain Guides', 'icon' => 'shield-check'],
                ['title' => 'Company-Owned Fleet', 'subtitle' => 'Vetted Mountain Drivers Included', 'icon' => 'car'],
                ['title' => 'Sustainable Tourism', 'subtitle' => 'Community-First Mountain Operations', 'icon' => 'leaf'],
                ['title' => 'Transparent Quotations', 'subtitle' => 'Clear PKR & USD Invoicing', 'icon' => 'wallet'],
                ['title' => '24/7 Ground Support', 'subtitle' => 'Islamabad, Hunza & Skardu Desks', 'icon' => 'headset'],
            ];

            foreach ($defaults as $idx => $item) {
                AwardRecognition::query()->create([
                    'title' => $item['title'],
                    'subtitle' => $item['subtitle'],
                    'icon' => $item['icon'],
                    'sort_order' => $idx,
                    'is_active' => true,
                ]);
            }
        }

        // Update existing Homepage awards_strip section heading to "Registrations & Recognitions".
        $homepage = CmsPage::query()->where('is_homepage', true)->first();
        if ($homepage !== null) {
            $versionIds = array_values(array_unique(array_filter([
                $homepage->published_version_id,
                $homepage->draft_version_id,
            ])));

            foreach ($versionIds as $versionId) {
                $version = CmsPageVersion::query()->with('sections')->find($versionId);
                if ($version === null) {
                    continue;
                }

                $version->sections
                    ->where('component_type', 'awards_strip')
                    ->each(function (CmsPageSection $section): void {
                        $config = is_array($section->config) ? $section->config : [];
                        $currentHeading = trim((string) ($config['heading'] ?? ''));
                        if ($currentHeading === '' || strcasecmp($currentHeading, 'Awards and Recognitions') === 0) {
                            $config['heading'] = 'Registrations & Recognitions';
                            $section->forceFill(['config' => $config])->save();
                        }
                    });
            }

            app(PageRendererService::class)->invalidatePage($homepage);
        }
    }
}
