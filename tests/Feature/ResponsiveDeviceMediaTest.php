<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Hotels\Models\Hotel;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Media\Services\MediaLibraryService;
use App\Modules\Media\Services\ResponsiveImageService;
use App\Modules\Rbac\Support\RbacCatalog;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Services\TourCatalogService;
use Database\Seeders\CmsDefaultPagesSeeder;
use Database\Seeders\PakistanDestinationsSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\SampleFleetSeeder;
use Database\Seeders\SampleHotelsSeeder;
use Database\Seeders\SampleNomadsSeeder;
use Database\Seeders\SampleToursSeeder;
use Database\Seeders\SampleVisualMediaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResponsiveDeviceMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->seed(PakistanDestinationsSeeder::class);
        $this->seed(SampleToursSeeder::class);
        $this->seed(SampleHotelsSeeder::class);
        $this->seed(SampleFleetSeeder::class);
        $this->seed(SampleNomadsSeeder::class);
        $this->seed(CmsDefaultPagesSeeder::class);
        $this->seed(SampleVisualMediaSeeder::class);
    }

    public function test_upload_generates_desktop_and_mobile_webp_and_supports_crop_rotate_editing(): void
    {
        Storage::fake('uploads');
        $admin = User::factory()->create(['account_type' => AccountType::Staff, 'is_active' => true]);
        $admin->assignRole(RbacCatalog::ROLE_SUPER_ADMIN);

        $img = imagecreatetruecolor(1600, 1000);
        $teal = imagecolorallocate($img, 13, 148, 136);
        imagefill($img, 0, 0, $teal);
        $tmpPath = tempnam(sys_get_temp_dir(), 'pp_resp_').'.png';
        imagepng($img, $tmpPath);
        imagedestroy($img);

        $uploaded = new UploadedFile($tmpPath, 'skardu-peak.png', 'image/png', null, true);
        $asset = app(MediaLibraryService::class)->uploadImage($uploaded, $admin, 'Skardu Panorama');

        $this->assertNotNull($asset->desktop_path);
        $this->assertNotNull($asset->mobile_path);
        $this->assertTrue(Storage::disk('uploads')->exists($asset->desktop_path));
        $this->assertTrue(Storage::disk('uploads')->exists($asset->mobile_path));

        // Verify actual generated dimensions (Desktop 1440x810 landscape vs Mobile 720x900 portrait).
        $desktopInfo = getimagesizefromstring((string) Storage::disk('uploads')->get($asset->desktop_path));
        $mobileInfo = getimagesizefromstring((string) Storage::disk('uploads')->get($asset->mobile_path));
        $this->assertSame(1440, $desktopInfo[0]);
        $this->assertSame(810, $desktopInfo[1]);
        $this->assertSame(720, $mobileInfo[0]);
        $this->assertSame(900, $mobileInfo[1]);

        // Edit via Crop + Rotate + Focal Point -> regenerates both Desktop & Mobile variants cleanly.
        $edited = app(ResponsiveImageService::class)->editMediaAsset(
            asset: $asset,
            cropX: 100,
            cropY: 50,
            cropWidth: 900,
            cropHeight: 600,
            rotateDegrees: 90,
            focalX: 35.0,
            focalY: 65.0,
        );

        $this->assertSame('35.00', (string) $edited->focal_x);
        $this->assertSame('65.00', (string) $edited->focal_y);
        $this->assertTrue(Storage::disk('uploads')->exists((string) $edited->desktop_path));
        $this->assertTrue(Storage::disk('uploads')->exists((string) $edited->mobile_path));

        // Uploading ONLY a desktop image on a Tour auto-generates its mobile WebP version.
        Storage::disk('uploads')->put('tours/desktop/sample-upload.png', (string) file_get_contents($tmpPath));
        $tour = Tour::query()->firstOrFail();
        $updatedTour = app(TourCatalogService::class)->saveTour($admin, $tour, [
            'title' => $tour->title,
            'hero_image_url' => 'tours/desktop/sample-upload.png',
            'hero_image_mobile_url' => '',
        ]);

        $this->assertSame('tours/desktop/sample-upload.png', $updatedTour->hero_image_url);
        $this->assertNotNull($updatedTour->hero_image_mobile_url);
        $this->assertStringEndsWith('-mobile.webp', (string) $updatedTour->hero_image_mobile_url);
        $this->assertTrue(Storage::disk('uploads')->exists((string) $updatedTour->hero_image_mobile_url));

        @unlink($tmpPath);
    }

    public function test_public_pages_serve_device_specific_desktop_and_mobile_picture_sources(): void
    {
        $tour = Tour::query()->where('status', Tour::STATUS_PUBLISHED)->firstOrFail();
        $hotel = Hotel::query()->firstOrFail();

        foreach ([
            '/',
            route('destinations.index'),
            route('tours.index'),
            $tour->publicUrl(),
            route('fleet.index'),
            $hotel->publicInfoUrl(),
            route('nomads.index'),
        ] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<picture', false)
                ->assertSee('media="(max-width: 767px)"', false)
                ->assertSee('media="(min-width: 768px)"', false);
        }
    }
}
