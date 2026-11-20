<?php

namespace App\Modules\Media\Services;

use App\Modules\Media\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Generates and resolves dedicated Desktop (16:9 widescreen) and Mobile (4:5 portrait)
 * optimized WebP image variants using PHP GD, with crop, rotate, and focal-point controls.
 */
final class ResponsiveImageService
{
    public const DESKTOP_WIDTH = 1440;

    public const DESKTOP_HEIGHT = 810;

    public const MOBILE_WIDTH = 720;

    public const MOBILE_HEIGHT = 900;

    /**
     * Resolve a stored disk-relative path or absolute/site-relative URL into a browser-ready URL.
     */
    public static function resolveUrl(?string $value, ?string $fallback = null): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return $fallback;
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, '/')) {
            return $raw;
        }

        return '/storage/uploads/'.ltrim($raw, '/');
    }

    /**
     * Generate dedicated Desktop (1440x810 WebP) and Mobile (720x900 WebP) variants from a stored image path.
     * Supports optional explicit crop box (in source pixels), rotation degrees (0/90/180/270), and focal point (0-100%).
     *
     * @return array{desktop_path: string, mobile_path: string, width: int, height: int}
     */
    public function generateDeviceVariants(
        string $sourcePath,
        string $disk = 'uploads',
        ?int $cropX = null,
        ?int $cropY = null,
        ?int $cropWidth = null,
        ?int $cropHeight = null,
        int $rotateDegrees = 0,
        float $focalX = 50.0,
        float $focalY = 50.0,
    ): array {
        $storage = Storage::disk($disk);
        if (! $storage->exists($sourcePath)) {
            throw new RuntimeException("Source image [{$sourcePath}] not found on disk [{$disk}].");
        }

        $bytes = $storage->get($sourcePath);
        if (! is_string($bytes) || $bytes === '') {
            throw new RuntimeException("Unable to read image bytes from [{$sourcePath}].");
        }

        $src = @imagecreatefromstring($bytes);
        if ($src === false) {
            throw new RuntimeException("GD could not decode image [{$sourcePath}].");
        }

        imagepalettetotruecolor($src);
        imagealphablending($src, true);
        imagesavealpha($src, true);

        // Apply rotation if requested (90, 180, 270).
        $normalizedRotate = (($rotateDegrees % 360) + 360) % 360;
        if ($normalizedRotate !== 0) {
            $rotated = imagerotate($src, -$normalizedRotate, 0);
            if ($rotated !== false) {
                imagedestroy($src);
                $src = $rotated;
            }
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);

        // Apply manual crop rectangle when specified.
        if ($cropWidth !== null && $cropHeight !== null && $cropWidth > 0 && $cropHeight > 0) {
            $cx = max(0, min($srcW - 1, (int) ($cropX ?? 0)));
            $cy = max(0, min($srcH - 1, (int) ($cropY ?? 0)));
            $cw = min($cropWidth, $srcW - $cx);
            $ch = min($cropHeight, $srcH - $cy);

            if ($cw >= 16 && $ch >= 16) {
                $cropped = imagecrop($src, ['x' => $cx, 'y' => $cy, 'width' => $cw, 'height' => $ch]);
                if ($cropped !== false) {
                    imagedestroy($src);
                    $src = $cropped;
                    $srcW = imagesx($src);
                    $srcH = imagesy($src);
                }
            }
        }

        $dir = trim(dirname($sourcePath), './');
        $baseName = pathinfo($sourcePath, PATHINFO_FILENAME);
        $prefix = $dir !== '' ? $dir.'/' : '';

        $desktopPath = "{$prefix}{$baseName}-desktop.webp";
        $mobilePath = "{$prefix}{$baseName}-mobile.webp";

        $desktopImg = $this->coverCropAndResize($src, self::DESKTOP_WIDTH, self::DESKTOP_HEIGHT, $focalX, $focalY);
        $storage->put($desktopPath, $this->encodeWebp($desktopImg, 84));
        imagedestroy($desktopImg);

        $mobileImg = $this->coverCropAndResize($src, self::MOBILE_WIDTH, self::MOBILE_HEIGHT, $focalX, $focalY);
        $storage->put($mobilePath, $this->encodeWebp($mobileImg, 82));
        imagedestroy($mobileImg);

        imagedestroy($src);

        return [
            'desktop_path' => $desktopPath,
            'mobile_path' => $mobilePath,
            'width' => $srcW,
            'height' => $srcH,
        ];
    }

    /**
     * Crop/rotate an existing MediaAsset and regenerate its Desktop & Mobile WebP derivatives.
     */
    public function editMediaAsset(
        MediaAsset $asset,
        ?int $cropX = null,
        ?int $cropY = null,
        ?int $cropWidth = null,
        ?int $cropHeight = null,
        int $rotateDegrees = 0,
        float $focalX = 50.0,
        float $focalY = 50.0,
    ): MediaAsset {
        $source = $asset->original_path ?? $asset->webp_path;
        if ($source === null) {
            throw new RuntimeException('Media asset has no readable source image to crop.');
        }

        $result = $this->generateDeviceVariants(
            sourcePath: $source,
            disk: $asset->disk,
            cropX: $cropX,
            cropY: $cropY,
            cropWidth: $cropWidth,
            cropHeight: $cropHeight,
            rotateDegrees: $rotateDegrees,
            focalX: $focalX,
            focalY: $focalY,
        );

        $asset->forceFill([
            'desktop_path' => $result['desktop_path'],
            'mobile_path' => $result['mobile_path'],
            'focal_x' => number_format(max(0, min(100, $focalX)), 2, '.', ''),
            'focal_y' => number_format(max(0, min(100, $focalY)), 2, '.', ''),
            'width' => $result['width'],
            'height' => $result['height'],
        ])->save();

        return $asset->fresh();
    }

    /**
     * Ensure that if an admin uploaded a Desktop image on a model without uploading a separate Mobile image,
     * a mobile WebP variant is automatically generated on the uploads disk.
     *
     * @return array{desktop: ?string, mobile: ?string}
     */
    public function syncEntityDeviceImages(?string $desktopValue, ?string $mobileValue, string $disk = 'uploads'): array
    {
        $desktop = filled($desktopValue) ? trim((string) $desktopValue) : null;
        $mobile = filled($mobileValue) ? trim((string) $mobileValue) : null;

        if ($desktop !== null && $mobile === null && ! str_starts_with($desktop, 'http') && ! str_starts_with($desktop, '/')) {
            if (Storage::disk($disk)->exists($desktop)) {
                try {
                    $generated = $this->generateDeviceVariants($desktop, $disk);
                    $mobile = $generated['mobile_path'];
                } catch (\Throwable) {
                    // Non-raster files (e.g. SVG) fall back cleanly to desktop path.
                }
            }
        }

        return ['desktop' => $desktop, 'mobile' => $mobile];
    }

    private function coverCropAndResize(\GdImage $src, int $targetW, int $targetH, float $focalX, float $focalY): \GdImage
    {
        $srcW = imagesx($src);
        $srcH = imagesy($src);

        // Don't excessively upscale tiny images; preserve aspect ratio at capped dimensions.
        $scale = max($targetW / max(1, $srcW), $targetH / max(1, $srcH));
        $outW = $scale > 1.0 ? (int) max(1, round($targetW / $scale)) : $targetW;
        $outH = $scale > 1.0 ? (int) max(1, round($targetH / $scale)) : $targetH;

        $targetRatio = $targetW / $targetH;
        $srcRatio = $srcW / max(1, $srcH);

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = (int) round($srcH * $targetRatio);
        } else {
            $cropW = $srcW;
            $cropH = (int) round($srcW / $targetRatio);
        }

        $fx = max(0.0, min(100.0, $focalX)) / 100.0;
        $fy = max(0.0, min(100.0, $focalY)) / 100.0;

        $srcX = (int) round(($srcW - $cropW) * $fx);
        $srcY = (int) round(($srcH - $cropH) * $fy);

        $dst = imagecreatetruecolor($outW, $outH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);

        imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $outW, $outH, $cropW, $cropH);

        return $dst;
    }

    private function encodeWebp(\GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);
        $data = ob_get_clean();

        if (! is_string($data) || $data === '') {
            throw new RuntimeException('GD failed to encode WebP image.');
        }

        return $data;
    }
}
