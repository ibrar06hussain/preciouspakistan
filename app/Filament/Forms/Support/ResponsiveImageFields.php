<?php

namespace App\Filament\Forms\Support;

use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Section;

/**
 * Reusable Filament 5 responsive image upload + interactive Crop/Rotate/Zoom Editor section
 * providing separate Desktop (16:9) and Mobile (4:5) image versions + Gallery uploader.
 */
final class ResponsiveImageFields
{
    public static function section(
        string $directory,
        string $desktopField = 'hero_image_url',
        string $mobileField = 'hero_image_mobile_url',
        bool $includeGallery = true,
        string $title = 'Responsive Images (Desktop & Mobile — Upload, Crop & Edit)',
    ): Section {
        $fields = [
            FileUpload::make($desktopField)
                ->label('Desktop Image (16:9 Widescreen — Shown on Desktop & Tablet)')
                ->disk('uploads')
                ->directory($directory.'/desktop')
                ->visibility('public')
                ->image()
                ->imageEditor()
                ->imageEditorAspectRatios(['16:9', '3:2', '4:3', null])
                ->imageEditorViewportWidth('1440')
                ->imageEditorViewportHeight('810')
                ->maxSize((int) config('precious.uploads.max_image_kb', 8192))
                ->openable()
                ->downloadable()
                ->helperText('Upload and click the pencil icon to crop, zoom, or rotate for Desktop screens (≥768px).'),

            FileUpload::make($mobileField)
                ->label('Mobile Image (4:5 Portrait — Shown on Phones)')
                ->disk('uploads')
                ->directory($directory.'/mobile')
                ->visibility('public')
                ->image()
                ->imageEditor()
                ->imageEditorAspectRatios(['4:5', '3:4', '1:1', null])
                ->imageEditorViewportWidth('720')
                ->imageEditorViewportHeight('900')
                ->maxSize((int) config('precious.uploads.max_image_kb', 8192))
                ->openable()
                ->downloadable()
                ->helperText('Optional dedicated Mobile crop (<768px). Leave empty to auto-generate a mobile WebP crop from the Desktop image.'),
        ];

        if ($includeGallery) {
            $fields[] = FileUpload::make('gallery')
                ->label('Photo Gallery (Upload, Reorder & Crop Multiple Photos)')
                ->disk('uploads')
                ->directory($directory.'/gallery')
                ->visibility('public')
                ->multiple()
                ->reorderable()
                ->image()
                ->imageEditor()
                ->imageEditorAspectRatios(['16:9', '4:3', '4:5', '1:1', null])
                ->maxFiles(12)
                ->maxSize((int) config('precious.uploads.max_image_kb', 8192))
                ->openable()
                ->columnSpanFull();
        }

        return Section::make($title)
            ->description('Upload images and use the built-in interactive Crop / Rotate / Zoom editor. Mobile visitors automatically receive the Mobile version while Desktop visitors receive the Desktop version.')
            ->columns(2)
            ->schema($fields);
    }
}
