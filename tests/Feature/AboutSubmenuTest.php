<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsPage;
use Database\Seeders\AboutSubmenuSeeder;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AboutSubmenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_submenu_seeder_populates_header_and_mobile_menus_idempotently_and_resolves_pages(): void
    {
        $this->seed([
            RbacSeeder::class,
            CmsDefaultPagesSeeder::class,
            AboutSubmenuSeeder::class,
        ]);

        // Running seeder a second time must be idempotent.
        $this->seed(AboutSubmenuSeeder::class);

        foreach ([CmsMenu::LOCATION_HEADER, CmsMenu::LOCATION_MOBILE] as $location) {
            $menu = CmsMenu::query()->where('location', $location)->firstOrFail();
            $aboutParent = $menu->items()
                ->whereNull('parent_id')
                ->where('url', '/about')
                ->first();

            $this->assertNotNull($aboutParent, "Expected top-level About item in [{$location}] menu.");

            $children = $menu->items()
                ->where('parent_id', $aboutParent->id)
                ->orderBy('sort_order')
                ->get(['label', 'url'])
                ->map(fn ($item): array => ['label' => $item->label, 'url' => $item->url])
                ->all();

            $this->assertSame(AboutSubmenuSeeder::SUBMENU_ITEMS, $children);
        }

        $homeHtml = $this->get('/')->assertOk()->getContent();
        foreach (AboutSubmenuSeeder::SUBMENU_ITEMS as $item) {
            $this->assertStringContainsString($item['url'], $homeHtml);
            $this->assertStringContainsString($item['label'], $homeHtml);
        }

        $this->assertDatabaseHas('cms_pages', [
            'slug' => 'register-as-guide',
            'status' => CmsPage::STATUS_PUBLISHED,
        ]);

        $this->get('/about')->assertOk()->assertSee('Company-Operated Travel Built on Clarity');
        $this->get('/register-as-guide')
            ->assertOk()
            ->assertSee('Register as a Tour &amp; Mountain Guide', false)
            ->assertSee('Submit Your Guide Registration');
        $this->get('/faq')->assertOk()->assertSee('Frequently Asked Questions');
        $this->get('/faqs')->assertOk()->assertSee('Frequently Asked Questions');
        $this->get('/contact')->assertOk()->assertSee('Request a Custom Pakistan Tour Quotation');
    }
}
