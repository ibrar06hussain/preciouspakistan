<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Services\PageBuilderService;
use App\Modules\Cms\Support\ComponentRegistry;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class HeroVideoSlideTest extends TestCase
{
    use RefreshDatabase;

    public function test_component_registry_validates_hero_video_slide_with_trim_mute_and_quality(): void
    {
        $registry = app(ComponentRegistry::class);

        $sanitized = $registry->validateAndSanitize('hero_banner', [
            'heading' => 'Discover Pakistan',
            'slides' => [
                [
                    'media_type' => 'video',
                    'video_url' => 'hero/videos/hunza-drone.mp4',
                    'image_url' => 'hero/desktop/hunza-poster.webp',
                    'trim_start' => 2.5,
                    'trim_end' => 14.0,
                    'mute_audio' => true,
                    'volume' => 80,
                    'video_quality' => 'fast_720p',
                    'location_badge' => 'Hunza Valley',
                    'caption' => 'Aerial Autumn Drone Reel',
                ],
            ],
        ]);

        $slide = $sanitized['slides'][0];
        $this->assertSame('video', $slide['media_type']);
        $this->assertSame('hero/videos/hunza-drone.mp4', $slide['video_url']);
        $this->assertSame(2.5, $slide['trim_start']);
        $this->assertSame(14.0, $slide['trim_end']);
        $this->assertTrue($slide['mute_audio']);
        $this->assertSame(0, $slide['volume']);
        $this->assertSame('fast_720p', $slide['video_quality']);
    }

    public function test_component_registry_rejects_traversal_in_video_path(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ComponentRegistry::class)->validateAndSanitize('hero_banner', [
            'heading' => 'Bad Video',
            'slides' => [
                [
                    'media_type' => 'video',
                    'video_url' => '../secret.mp4',
                ],
            ],
        ]);
    }

    public function test_homepage_renders_optimized_muted_trimmed_hero_video(): void
    {
        $this->seed([RbacSeeder::class, CmsDefaultPagesSeeder::class]);

        $admin = User::factory()->create(['account_type' => 'staff', 'is_active' => true]);
        $admin->assignRole('Super Admin');

        $home = CmsPage::query()->where('is_homepage', true)->firstOrFail();
        $builder = app(PageBuilderService::class);

        $builder->saveDraft($admin, $home, [], [
            [
                'component_type' => 'hero_banner',
                'is_visible' => true,
                'config' => [
                    'heading' => 'Video Hero',
                    'slides' => [
                        [
                            'media_type' => 'video',
                            'video_url' => 'hero/videos/skardu-reel.mp4',
                            'image_url' => 'hero/desktop/skardu-poster.webp',
                            'trim_start' => 1.5,
                            'trim_end' => 10.0,
                            'mute_audio' => true,
                            'video_quality' => 'fast_720p',
                            'location_badge' => 'Skardu',
                        ],
                    ],
                ],
            ],
        ]);
        $builder->publishPage($admin, $home->fresh());

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('/storage/uploads/hero/videos/skardu-reel.mp4#t=1.5,10', false);
        $response->assertSee('poster="/storage/uploads/hero/desktop/skardu-poster.webp"', false);
        $response->assertSee('preload="metadata"', false);
        $response->assertSee('muted', false);
    }
}
