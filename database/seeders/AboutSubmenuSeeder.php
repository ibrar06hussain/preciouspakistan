<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsMenuItem;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Services\MenuService;
use App\Modules\Cms\Services\PageBuilderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AboutSubmenuSeeder extends Seeder
{
    /**
     * @var list<array{label: string, url: string}>
     */
    public const SUBMENU_ITEMS = [
        ['label' => 'About Us', 'url' => '/about'],
        ['label' => 'Blogs', 'url' => '/blogs'],
        ['label' => 'Registered as Guide', 'url' => '/register-as-guide'],
        ['label' => 'FAQ', 'url' => '/faq'],
        ['label' => 'Contact Us', 'url' => '/contact'],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach ([CmsMenu::LOCATION_HEADER => 'Primary Header', CmsMenu::LOCATION_MOBILE => 'Mobile Navigation'] as $location => $defaultName) {
                $menu = CmsMenu::query()->firstOrCreate(
                    ['location' => $location],
                    ['name' => $defaultName, 'is_active' => true]
                );

                $aboutParent = CmsMenuItem::query()
                    ->where('menu_id', $menu->id)
                    ->whereNull('parent_id')
                    ->where(function ($q): void {
                        $q->whereRaw('LOWER(label) IN (?, ?)', ['about', 'about us'])
                            ->orWhere('url', '/about');
                    })
                    ->orderBy('sort_order')
                    ->first();

                if ($aboutParent === null) {
                    $maxSort = (int) CmsMenuItem::query()
                        ->where('menu_id', $menu->id)
                        ->whereNull('parent_id')
                        ->max('sort_order');

                    $aboutParent = CmsMenuItem::query()->create([
                        'menu_id' => $menu->id,
                        'parent_id' => null,
                        'label' => 'About',
                        'url' => '/about',
                        'target' => '_self',
                        'sort_order' => $maxSort + 1,
                        'is_visible' => true,
                        'device_visibility' => 'all',
                    ]);
                } else {
                    $aboutParent->update([
                        'label' => 'About',
                        'url' => '/about',
                        'is_visible' => true,
                    ]);
                }

                $existingChildren = CmsMenuItem::query()
                    ->where('menu_id', $menu->id)
                    ->where('parent_id', $aboutParent->id)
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
                            'parent_id' => $aboutParent->id,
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

        $this->seedRegisterAsGuidePage();
    }

    private function seedRegisterAsGuidePage(): void
    {
        if (CmsPage::query()->where('slug', 'register-as-guide')->exists()) {
            return;
        }

        app(PageBuilderService::class)->createPage(
            actor: null,
            pageData: [
                'title' => 'Register as Guide',
                'slug' => 'register-as-guide',
                'is_homepage' => false,
                'seo_title' => 'Register as a Guide — Precious Pakistan',
                'seo_description' => 'Apply to join Precious Pakistan as a licensed tour guide, trekking leader, or regional travel specialist across Pakistan.',
            ],
            sections: [
                [
                    'component_type' => 'hero_banner',
                    'style_preset' => 'dark',
                    'config' => [
                        'badge' => 'Join Precious Pakistan Field Team',
                        'heading' => 'Register as a Tour & Mountain Guide',
                        'subheading' => 'Partner with Precious Pakistan as a licensed cultural guide, alpine trekking leader, or regional specialist across Pakistan.',
                        'show_search_bar' => false,
                    ],
                ],
                [
                    'component_type' => 'cards_grid',
                    'style_preset' => 'surface',
                    'config' => [
                        'eyebrow' => 'Who Can Apply',
                        'heading' => 'Guide Roles & Standards',
                        'columns' => 3,
                        'cards' => [
                            [
                                'icon' => 'compass',
                                'title' => 'Cultural & Heritage Guides',
                                'body' => 'Licensed historians and multilingual city guides for Islamabad, Lahore, Taxila, Mohenjo-daro, Peshawar, and Multan heritage circuits.',
                            ],
                            [
                                'icon' => 'mountain',
                                'title' => 'Alpine & Trekking Leaders',
                                'body' => 'Certified Karakoram, Himalaya, and Hindu Kush expedition leaders trained in wilderness first aid and high-altitude safety.',
                            ],
                            [
                                'icon' => 'shield-check',
                                'title' => 'Regional Valley Specialists',
                                'body' => 'Trusted local coordinators based in Hunza, Skardu, Astore, Chitral, Swat, and Neelum Valley committed to safe guest care.',
                            ],
                        ],
                    ],
                ],
                [
                    'component_type' => 'contact_form',
                    'style_preset' => 'default',
                    'config' => [
                        'eyebrow' => 'Guide Application',
                        'heading' => 'Submit Your Guide Registration',
                        'subtitle' => 'Share your home region, guiding languages, certifications (DTS / Alpine Club / First Aid), and years of guiding experience.',
                        'show_phone_field' => true,
                        'show_trip_dates_field' => false,
                        'consent_text' => 'I confirm my guiding credentials are accurate and consent to Precious Pakistan reviewing my application.',
                    ],
                ],
            ],
            publishImmediately: true,
        );
    }
}
