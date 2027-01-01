<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Resources\BlogPostResource;
use App\Models\User;
use App\Modules\Blog\Models\BlogPost;
use App\Modules\Blog\Support\BlogVideoEmbedder;
use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Support\HtmlSanitizerService;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Rbac\Support\RbacCatalog;
use Database\Seeders\AboutSubmenuSeeder;
use Database\Seeders\BlogSetupSeeder;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\DynamicSitePagesSeeder;
use Database\Seeders\RbacSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

        // Homepage renders blogs_slider without vehicles_carousel, and footer links directly to /fleet.
        $homeResponse = $this->get('/');
        $homeResponse->assertOk();
        $homeHtml = $homeResponse->getContent();
        $this->assertStringNotContainsString('data-cms-section="vehicles_carousel"', $homeHtml);
        $this->assertStringNotContainsString('data-cms-section="stories_guides"', $homeHtml);
        $this->assertStringContainsString('data-cms-section="blogs_slider"', $homeHtml);
        $this->assertStringContainsString('href="/fleet"', $homeHtml);
        $homeResponse->assertSee('Company Fleet &amp; Cars', false);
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

    public function test_blog_gallery_videos_embedder_and_jodit_inline_images_work(): void
    {
        $this->seed(RbacSeeder::class);
        $admin = $this->makeSuperAdmin();
        $this->actingAs($admin);

        // Video embedder resolves YouTube, Vimeo, uploaded file, direct MP4, and rejects unsafe schemes.
        $yt = BlogVideoEmbedder::resolveItem([
            'source_type' => 'external',
            'external_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'title' => 'Hunza Drone Clip',
        ]);
        $this->assertSame('embed', $yt['type']);
        $this->assertStringContainsString('youtube-nocookie.com/embed/dQw4w9WgXcQ', $yt['embed_url']);

        $vimeo = BlogVideoEmbedder::resolveItem([
            'source_type' => 'external',
            'external_url' => 'https://vimeo.com/123456789',
        ]);
        $this->assertSame('embed', $vimeo['type']);
        $this->assertStringContainsString('player.vimeo.com/video/123456789', $vimeo['embed_url']);

        $uploaded = BlogVideoEmbedder::resolveItem([
            'source_type' => 'upload',
            'video_file' => 'blogs/videos/sample-clip.mp4',
            'title' => 'Uploaded Jeep Track',
        ]);
        $this->assertSame('video', $uploaded['type']);
        $this->assertSame('video/mp4', $uploaded['mime']);

        $this->assertNull(BlogVideoEmbedder::resolveItem([
            'source_type' => 'external',
            'external_url' => 'javascript:alert(1)',
        ]));

        // HTML sanitizer preserves inline images from Jodit while stripping scripts.
        $sanitizer = app(HtmlSanitizerService::class);
        $cleanHtml = $sanitizer->sanitizeRichHtml(
            '<p>Intro</p><figure><img src="/storage/uploads/media/hunza.webp" alt="Hunza View" loading="lazy"></figure><script>alert(1)</script>',
            'body_html'
        );
        $this->assertStringContainsString('<img src="/storage/uploads/media/hunza.webp"', $cleanHtml);
        $this->assertStringNotContainsString('<script>', $cleanHtml);

        // Blog post renders inline editor image, photo gallery, YouTube embed, Vimeo embed, and uploaded video.
        $post = BlogPost::query()->create([
            'title' => 'Multimedia Karakoram Journal',
            'slug' => 'multimedia-karakoram-journal',
            'category' => 'road_trips_fleet',
            'excerpt' => 'Photos and videos from the KKH.',
            'body_html' => $cleanHtml,
            'gallery' => [
                '/images/samples/desktop/dest-hunza.svg',
                '/images/samples/desktop/car-prado.svg',
            ],
            'videos' => [
                [
                    'source_type' => 'external',
                    'external_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                    'title' => 'Passu Cones Aerial',
                    'caption' => 'Shot in October.',
                ],
                [
                    'source_type' => 'external',
                    'external_url' => 'https://vimeo.com/123456789',
                    'title' => 'Attabad Boat Ride',
                ],
                [
                    'source_type' => 'upload',
                    'video_file' => 'blogs/videos/sample-clip.mp4',
                    'title' => 'Deosai 4x4 Drive',
                ],
            ],
            'status' => BlogPost::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $response = $this->get($post->publicUrl());
        $response->assertOk();
        $response->assertSee('/storage/uploads/media/hunza.webp', false);
        $response->assertSee('Photo Gallery');
        $response->assertSee('2 photos');
        $response->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0', false);
        $response->assertSee('https://player.vimeo.com/video/123456789?dnt=1', false);
        $response->assertSee('Passu Cones Aerial');
        $response->assertSee('Deosai 4x4 Drive');

        // Jodit multipart upload accepts Jodit's files[] payload and returns data.files.
        Storage::fake('public');
        Storage::fake('uploads');
        $uploadResponse = $this->post('/admin/media/jodit-upload', [
            'files' => [UploadedFile::fake()->image('valley.png', 400, 300)],
        ], ['Accept' => 'application/json']);

        $uploadResponse->assertOk();
        $uploadResponse->assertJsonPath('success', true);
        $this->assertNotEmpty($uploadResponse->json('url'));
        $this->assertNotEmpty($uploadResponse->json('data.files.0'));
    }
}
