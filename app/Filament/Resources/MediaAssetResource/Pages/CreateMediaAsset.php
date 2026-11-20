<?php

namespace App\Filament\Resources\MediaAssetResource\Pages;

use App\Filament\Resources\MediaAssetResource;
use App\Modules\Media\Services\MediaLibraryService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CreateMediaAsset extends CreateRecord
{
    protected static string $resource = MediaAssetResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $storedPath = (string) ($data['uploaded_file'] ?? '');
        $absolutePath = Storage::disk('uploads')->path($storedPath);
        $mime = mime_content_type($absolutePath) ?: 'image/jpeg';

        $uploadedFile = new UploadedFile(
            path: $absolutePath,
            originalName: basename($storedPath),
            mimeType: $mime,
            test: true,
        );

        $asset = app(MediaLibraryService::class)->uploadImage(
            file: $uploadedFile,
            uploader: auth()->user(),
            altText: $data['alt_text'] ?? null,
            caption: $data['caption'] ?? null,
            licenseAttribution: $data['license_attribution'] ?? null,
        );

        Storage::disk('uploads')->delete($storedPath);

        return $asset;
    }
}
