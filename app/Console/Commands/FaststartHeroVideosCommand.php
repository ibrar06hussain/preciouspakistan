<?php

namespace App\Console\Commands;

use App\Modules\Media\Services\Mp4FaststartService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class FaststartHeroVideosCommand extends Command
{
    protected $signature = 'media:faststart-hero-videos';

    protected $description = 'Relocate MP4 moov atoms to the beginning of hero banner videos for instant progressive streaming';

    public function handle(Mp4FaststartService $faststart): int
    {
        $disk = Storage::disk('uploads');
        $files = $disk->exists('hero/videos') ? $disk->files('hero/videos') : [];

        $candidates = array_values(array_filter(
            $files,
            fn (string $path): bool => in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp4', 'm4v', 'mov'], true)
        ));

        if ($candidates === []) {
            $this->info('No hero videos found in uploads/hero/videos.');

            return self::SUCCESS;
        }

        foreach ($candidates as $relPath) {
            $fullPath = $disk->path($relPath);
            $before = $this->formatBoxOrder($faststart->readTopLevelBoxes($fullPath));

            if ($faststart->isFaststart($fullPath)) {
                $this->line("[OK] {$relPath} already faststart ({$before})");
                continue;
            }

            if ($faststart->optimizeInPlace($fullPath)) {
                $after = $this->formatBoxOrder($faststart->readTopLevelBoxes($fullPath));
                $this->info("[OPTIMIZED] {$relPath}: {$before} -> {$after}");
            } else {
                $this->warn("[SKIPPED] {$relPath} could not be relocated ({$before})");
            }
        }

        return self::SUCCESS;
    }

    /**
     * @param  list<array{type: string, offset: int, size: int, header_size: int}>|null  $boxes
     */
    private function formatBoxOrder(?array $boxes): string
    {
        if ($boxes === null) {
            return 'unreadable';
        }

        return implode(' -> ', array_map(fn (array $b): string => $b['type'].'@'.$b['offset'], $boxes));
    }
}
