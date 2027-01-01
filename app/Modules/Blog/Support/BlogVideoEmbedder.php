<?php

declare(strict_types=1);

namespace App\Modules\Blog\Support;

use App\Modules\Media\Services\ResponsiveImageService;

final class BlogVideoEmbedder
{
    /**
     * Resolve a stored blog video repeater entry into a safe renderable payload.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, string|null>|null
     */
    public static function resolveItem(array $item): ?array
    {
        $sourceType = strtolower(trim((string) ($item['source_type'] ?? '')));
        $title = trim((string) ($item['title'] ?? '')) ?: null;
        $caption = trim((string) ($item['caption'] ?? '')) ?: null;
        $videoFile = trim((string) ($item['video_file'] ?? ''));
        $externalUrl = trim((string) ($item['external_url'] ?? ''));

        if ($sourceType === 'upload' || ($sourceType === '' && $videoFile !== '')) {
            $resolvedSrc = ResponsiveImageService::resolveUrl($videoFile);
            if ($resolvedSrc === null || $resolvedSrc === '') {
                return null;
            }

            return [
                'type' => 'video',
                'provider' => 'upload',
                'src' => $resolvedSrc,
                'mime' => self::mimeForPath($resolvedSrc),
                'title' => $title,
                'caption' => $caption,
            ];
        }

        if ($externalUrl === '') {
            return null;
        }

        if (preg_match('/^(?:javascript|vbscript|data):/i', $externalUrl) === 1) {
            return null;
        }

        $scheme = strtolower((string) parse_url($externalUrl, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        // YouTube (watch, youtu.be, shorts, embed)
        if (preg_match(
            '/(?:youtube\.com\/(?:watch\?.*?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/i',
            $externalUrl,
            $ytMatch
        ) === 1) {
            return [
                'type' => 'embed',
                'provider' => 'youtube',
                'embed_url' => 'https://www.youtube-nocookie.com/embed/'.$ytMatch[1].'?rel=0',
                'title' => $title ?? 'YouTube Video',
                'caption' => $caption,
            ];
        }

        // Vimeo (vimeo.com/{id} or player.vimeo.com/video/{id})
        if (preg_match(
            '/(?:player\.)?vimeo\.com\/(?:video\/)?(\d{5,15})/i',
            $externalUrl,
            $vimeoMatch
        ) === 1) {
            return [
                'type' => 'embed',
                'provider' => 'vimeo',
                'embed_url' => 'https://player.vimeo.com/video/'.$vimeoMatch[1].'?dnt=1',
                'title' => $title ?? 'Vimeo Video',
                'caption' => $caption,
            ];
        }

        // Direct external video file URL (.mp4, .webm, .mov, .ogg)
        $path = strtolower((string) parse_url($externalUrl, PHP_URL_PATH));
        if (preg_match('/\.(mp4|m4v|webm|mov|ogg|ogv)$/i', $path) === 1) {
            return [
                'type' => 'video',
                'provider' => 'external_file',
                'src' => $externalUrl,
                'mime' => self::mimeForPath($path),
                'title' => $title,
                'caption' => $caption,
            ];
        }

        return null;
    }

    private static function mimeForPath(string $path): string
    {
        $ext = strtolower(pathinfo((string) parse_url($path, PHP_URL_PATH), PATHINFO_EXTENSION));

        return match ($ext) {
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
            'ogg', 'ogv' => 'video/ogg',
            default => 'video/mp4',
        };
    }
}
