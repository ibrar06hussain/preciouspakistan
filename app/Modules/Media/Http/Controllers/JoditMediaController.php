<?php

namespace App\Modules\Media\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Media\Services\MediaLibraryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

final class JoditMediaController extends Controller
{
    public function __construct(
        private readonly MediaLibraryService $media,
    ) {}

    public function upload(Request $request): JsonResponse
    {
        $maxKb = (int) config('precious.uploads.max_image_kb', 8192);

        $uploadedFiles = [];
        if ($request->hasFile('file')) {
            $request->validate([
                'file' => ['required', 'file', 'max:'.$maxKb],
                'alt_text' => ['nullable', 'string', 'max:255'],
            ]);
            $single = $request->file('file');
            if ($single instanceof UploadedFile) {
                $uploadedFiles[] = $single;
            }
        } elseif ($request->hasFile('files')) {
            $rawFiles = $request->file('files');
            if ($rawFiles instanceof UploadedFile) {
                $request->validate([
                    'files' => ['required', 'file', 'max:'.$maxKb],
                ]);
                $uploadedFiles[] = $rawFiles;
            } elseif (is_array($rawFiles)) {
                $request->validate([
                    'files' => ['required', 'array', 'min:1'],
                    'files.*' => ['required', 'file', 'max:'.$maxKb],
                ]);
                foreach ($rawFiles as $f) {
                    if ($f instanceof UploadedFile) {
                        $uploadedFiles[] = $f;
                    }
                }
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => 'No image file was provided.',
                'data' => ['messages' => ['No image file was provided.']],
            ], 422);
        }

        $urls = [];
        $isImages = [];
        $firstAsset = null;

        try {
            foreach ($uploadedFiles as $file) {
                $asset = $this->media->uploadImage(
                    file: $file,
                    uploader: $request->user(),
                    altText: $request->input('alt_text'),
                );
                $firstAsset ??= $asset;
                $urls[] = $asset->preferredUrl();
                $isImages[] = true;
            }
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'data' => ['messages' => [$e->getMessage()]],
            ], 422);
        }

        return response()->json([
            'success' => true,
            'asset_id' => $firstAsset?->id,
            'uuid' => $firstAsset?->uuid,
            'url' => $urls[0] ?? null,
            'webp_path' => $firstAsset?->webp_path,
            'avif_path' => $firstAsset?->avif_path,
            'alt_text' => $firstAsset?->alt_text,
            'data' => [
                'baseurl' => '',
                'files' => $urls,
                'isImages' => $isImages,
                'messages' => [],
            ],
        ]);
    }

    public function browse(): JsonResponse
    {
        $assets = MediaAsset::query()
            ->orderByDesc('id')
            ->limit(60)
            ->get()
            ->map(fn (MediaAsset $a): array => [
                'id' => $a->id,
                'uuid' => $a->uuid,
                'filename' => $a->original_filename,
                'url' => $a->preferredUrl(),
                'alt_text' => $a->alt_text,
                'width' => $a->width,
                'height' => $a->height,
            ])
            ->all();

        return response()->json(['success' => true, 'files' => $assets]);
    }
}
