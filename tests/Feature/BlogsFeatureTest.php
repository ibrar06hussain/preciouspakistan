<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\BlogPostResource;
use App\Models\User;
use App\Modules\Blog\Models\BlogPost;
use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Rbac\Support\RbacCatalog;
use Database\Seeders\AboutSubmenuSeeder;
use Database\Seeders\BlogSetupSeeder;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\DynamicSitePagesSeeder;
use Database\Seeders\RbacSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlogsFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function makeSuperAdmin(): User
    {
        $user = User::query()->create([
            'name' => 'Super Admin',
            'email' => 'blogs-admin@preciouspakistan.com',
            'password' => bcrypt('Secret123!'),
            'account_type' => AccountType::Staff,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->assignRole(RbacCatalog::ROLE_SUPER_ADMIN);

        return $user;
    }

    public function test_blogs_seeder_about_menu_homepage_slider_and_public_pages_work(): void
    {
        $this->seed([
            RbacSeeder::class,
            CmsDefaultPagesSeeder::class,
            DynamicSitePagesSeeder::class,
            AboutSubmenuSeeder::class,
            BlogSetupSeeder::class,
        ]);

        // Re-running seeders is idempotent.
        $this->seed([AboutSubmenuSeeder::class, BlogSetupSeeder::class]);

        // About dropdown contains Blogs right after About Us in both header & mobile menus.
        foreach ([CmsMenu::LOCATION_HEADER, CmsMenu::LOCATION_MOBILE] as $location) {
            $menu = CmsMenu::query()->where('location', $location)->firstOrFail();
            $aboutParent = $menu->items()->whereNull('parent_id')->where('url', '/about')->firstOrFail();
            $children = $menu->items()
                ->where('parent_id', $aboutParent->id)
                ->orderBy('sort_order')
                ->get(['label', 'url'])
                ->map(fn ($item): array => ['label' => $item->label, 'url' => $item->url])
                ->all();

            $this->assertSame(AboutSubmenuSeeder::SUBMENU_ITEMS, $children);
            $this->assertSame(['label' => 'Blogs', 'url' => '/blogs'], $children[1]);
        }

        // /blogs is a protected CMS system page.
        $blogsPage = CmsPage::query()->where('slug', 'blogs')->first();
        $this->assertNotNull($blogsPage);
        $this->assertTrue($blogsPage->isSystemPage());

        // Homepage renders blogs_slider directly after vehicles_carousel.
        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeHtml = $homeResponse->getContent();
        $carsPos = strpos($homeHtml, 'data-cms-section="vehicles_carousel"');
        $blogsPos = strpos($homeHtml, 'data-cms-section="blogs_slider"');
        $this->assertNotFalse($carsPos);
        $this->assertNotFalse($blogsPos);
        $this->assertGreaterThan($carsPos, $blogsPos, 'Expected blogs_slider section after vehicles_carousel on Homepage.');
        $homeResponse->assertSee('Blossom &amp; Autumn Calendar', false);
        $homeResponse->assertSee('View All Blogs');

        // Separate /blogs page lists published posts and supports category/search filtering.
        $this->get('/blogs')
            ->assertOk()
            ->assertSee('Blossom &amp; Autumn Calendar', false)
            ->assertSee('Karakoram Highway Road Trip');

        $this->get('/blogs?category=road_trips_fleet')
            ->assertOk()
            ->assertSee('Karakoram Highway Road Trip')
            ->assertDontSee('5,000 Years of Heritage');

        // Individual blog post detail page returns 200 OK; draft posts return 404.
        $this->get('/blogs/best-time-to-visit-hunza-and-skardu')
            ->assertOk()
            ->assertSee('Spring Blossoms')
            ->assertSee('Related Articles');

        BlogPost::query()->create([
            'title' => 'Internal Draft Note',
            'slug' => 'internal-draft-note',
            'category' => 'travel_guide',
            'body_html' => '<p>Draft only</p>',
            'status' => BlogPost::STATUS_DRAFT,
        ]);

        $this->get('/blogs/internal-draft-note')->assertNotFound();
        $this->get('/blogs')->assertDontSee('Internal Draft Note');
    }

    public function test_admin_can_access_blog_posts_resource_and_global_search(): void
    {
        $this->seed([RbacSeeder::class, BlogSetupSeeder::class]);
        $admin = $this->makeSuperAdmin();
        $this->actingAs($admin);
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->assertSame('Website & SEO', BlogPostResource::getNavigationGroup());
        $this->assertNotEmpty(BlogPostResource::getGlobalSearchResults('Karakoram Highway'));

        $this->get('/admin/blog-posts')->assertOk()->assertSee('Blog Posts');
        $this->get('/admin/blog-posts/create')->assertOk();
    }
}
