<?php

namespace App\Modules\Media\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Optimizes hero background videos for fast web delivery (720p/1080p H.264, +faststart,
 * optional trim range, and audio stripping/volume adjustment) when FFmpeg is available.
 * Falls back gracefully to browser-enforced trim/mute/volume when FFmpeg is not installed.
 */
final class HeroVideoOptimizerService
{
    public function __construct(
        private readonly ?Mp4FaststartService $faststart = null,
    ) {}
    public function isFfmpegAvailable(): bool
    {
        return $this->resolveFfmpegBinary() !== null;
    }

    public function resolveFfmpegBinary(): ?string
    {
        $configured = config('precious.uploads.ffmpeg_path');
        if (is_string($configured) && trim($configured) !== '' && is_file(trim($configured))) {
            return trim($configured);
        }

        $cmd = PHP_OS_FAMILY === 'Windows' ? ['where.exe', 'ffmpeg'] : ['which', 'ffmpeg'];
        $probe = new Process($cmd);
        $probe->setTimeout(3);
        $probe->run();

        if (! $probe->isSuccessful()) {
            return null;
        }

        $firstLine = trim((string) strtok($probe->getOutput(), "\r\n"));

        return $firstLine !== '' && is_file($firstLine) ? $firstLine : null;
    }

    public function optimizeSlideVideo(
        string $relativePath,
        float $trimStart = 0.0,
        ?float $trimEnd = null,
        bool $muteAudio = true,
        int $volume = 0,
        string $quality = 'fast_720p',
    ): string {
        $disk = Storage::disk('uploads');
        if ($relativePath === '' || str_starts_with($relativePath, 'http://') || str_starts_with($relativePath, 'https://') || str_starts_with($relativePath, '/')) {
            return $relativePath;
        }

        if (! $disk->exists($relativePath)) {
            return $relativePath;
        }

        if ($quality === 'original' && $trimStart <= 0.0 && $trimEnd === null && ! $muteAudio && $volume === 100) {
            $this->applyFaststartFallback($disk->path($relativePath));

            return $relativePath;
        }

        $ffmpeg = $this->resolveFfmpegBinary();
        if ($ffmpeg === null) {
            $this->applyFaststartFallback($disk->path($relativePath));

            return $relativePath;
        }

        $signature = substr(sha1(json_encode([
            $relativePath,
            $trimStart,
            $trimEnd,
            $muteAudio,
            $volume,
            $quality,
        ]) ?: $relativePath), 0, 12);

        $outputRelative = "hero/videos/opt-{$signature}.mp4";
        if ($disk->exists($outputRelative)) {
            return $outputRelative;
        }

        $inputAbsolute = $disk->path($relativePath);
        $outputAbsolute = $disk->path($outputRelative);
        $outputDir = dirname($outputAbsolute);
        if (! is_dir($outputDir)) {
            @mkdir($outputDir, 0755, true);
        }

        $args = [$ffmpeg, '-y'];

        if ($trimStart > 0.0) {
            $args[] = '-ss';
            $args[] = number_format($trimStart, 2, '.', '');
        }

        if ($trimEnd !== null && $trimEnd > $trimStart) {
            $args[] = '-to';
            $args[] = number_format($trimEnd, 2, '.', '');
        }

        $args = array_merge($args, ['-i', $inputAbsolute]);

        if ($quality === 'fast_720p') {
            $args = array_merge($args, ['-vf', "scale='min(1280,iw)':-2"]);
        } elseif ($quality === 'balanced_1080p') {
            $args = array_merge($args, ['-vf', "scale='min(1920,iw)':-2"]);
        }

        $args = array_merge($args, [
            '-c:v', 'libx264',
            '-preset', 'veryfast',
            '-crf', $quality === 'fast_720p' ? '27' : '24',
            '-pix_fmt', 'yuv420p',
            '-movflags', '+faststart',
        ]);

        if ($muteAudio || $volume <= 0) {
            $args[] = '-an';
        } else {
            $volScalar = number_format(max(0.0, min(1.0, $volume / 100)), 2, '.', '');
            $args = array_merge($args, ['-c:a', 'aac', '-b:a', '96k', '-af', "volume={$volScalar}"]);
        }

        $args[] = $outputAbsolute;

        $process = new Process($args);
        $process->setTimeout(120);
        $process->run();

        if ($process->isSuccessful() && is_file($outputAbsolute) && filesize($outputAbsolute) > 0) {
            return $outputRelative;
        }

        @unlink($outputAbsolute);
        $this->applyFaststartFallback($inputAbsolute);

        return $relativePath;
    }

    private function applyFaststartFallback(string $absolutePath): void
    {
        $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
        if (! in_array($ext, ['mp4', 'm4v', 'mov'], true)) {
            return;
        }

        ($this->faststart ?? new Mp4FaststartService)->optimizeInPlace($absolutePath);
    }
}
