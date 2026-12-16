<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Support\ResponsiveImageFields;
use App\Filament\Resources\MediaAssetResource\Pages;
use App\Modules\Media\Models\MediaAsset;
use App\Modules\Media\Services\MediaLibraryService;
use App\Modules\Media\Services\ResponsiveImageService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use RuntimeException;
use UnitEnum;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-photo';

    protected static string|UnitEnum|null $navigationGroup = 'Website & SEO';

    protected static ?string $navigationLabel = 'Media Library';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Upload & Crop Image')
                ->description('Upload an image and click the pencil icon to crop, zoom, or rotate. Dedicated Desktop (1440×810 WebP) and Mobile (720×900 WebP) variants are generated automatically.')
                ->visibleOn('create')
                ->schema([
                    ResponsiveImageFields::allowAllImages(FileUpload::make('uploaded_file'))
                        ->label('Image File (Built-In Crop & Editor)')
                        ->disk('uploads')
                        ->directory('media/incoming')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['16:9', '4:3', '4:5', '1:1', null])
                        ->required()
                        ->maxSize((int) config('precious.uploads.max_image_kb', 8192)),
                ]),

            Section::make('Media SEO & Focal Point')
                ->columns(2)
                ->schema([
                    TextInput::make('alt_text')->label('Alt Text (Required for SEO & Accessibility)')->maxLength(255),
                    TextInput::make('caption')->maxLength(500),
                    TextInput::make('license_attribution')->maxLength(255),
                    TextInput::make('focal_x')->label('Focal Point X (%)')->numeric()->minValue(0)->maxValue(100)->default(50),
                    TextInput::make('focal_y')->label('Focal Point Y (%)')->numeric()->minValue(0)->maxValue(100)->default(50),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('original_filename')->searchable()->sortable()->limit(32),
                TextColumn::make('mime_type')->badge(),
                TextColumn::make('width')->label('Dims')->formatStateUsing(fn ($state, MediaAsset $r): string => ($r->width && $r->height) ? "{$r->width}×{$r->height}" : '—'),
                IconColumn::make('desktop_path')->label('Desktop')->boolean(fn (MediaAsset $r): bool => $r->desktop_path !== null),
                IconColumn::make('mobile_path')->label('Mobile')->boolean(fn (MediaAsset $r): bool => $r->mobile_path !== null),
                IconColumn::make('webp_path')->label('WebP')->boolean(fn (MediaAsset $r): bool => $r->webp_path !== null),
                IconColumn::make('avif_path')->label('AVIF')->boolean(fn (MediaAsset $r): bool => $r->avif_path !== null),
                TextColumn::make('alt_text')->placeholder('Missing Alt!')->limit(28),
                TextColumn::make('usages_count')->counts('usages')->label('Refs'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('crop_edit')
                    ->label('Crop & Device Variants')
                    ->icon('heroicon-o-scissors')
                    ->color('primary')
                    ->form([
                        TextInput::make('crop_x')->label('Crop X (px)')->numeric()->minValue(0),
                        TextInput::make('crop_y')->label('Crop Y (px)')->numeric()->minValue(0),
                        TextInput::make('crop_width')->label('Crop Width (px)')->numeric()->minValue(16),
                        TextInput::make('crop_height')->label('Crop Height (px)')->numeric()->minValue(16),
                        Select::make('rotate_degrees')
                            ->label('Rotate Image')
                            ->options([0 => '0° (No Rotation)', 90 => '90° Clockwise', 180 => '180°', 270 => '270° Clockwise'])
                            ->default(0),
                        TextInput::make('focal_x')->label('Focal Point X (%)')->numeric()->minValue(0)->maxValue(100)->default(50),
                        TextInput::make('focal_y')->label('Focal Point Y (%)')->numeric()->minValue(0)->maxValue(100)->default(50),
                    ])
                    ->action(function (MediaAsset $record, array $data): void {
                        try {
                            app(ResponsiveImageService::class)->editMediaAsset(
                                asset: $record,
                                cropX: filled($data['crop_x'] ?? null) ? (int) $data['crop_x'] : null,
                                cropY: filled($data['crop_y'] ?? null) ? (int) $data['crop_y'] : null,
                                cropWidth: filled($data['crop_width'] ?? null) ? (int) $data['crop_width'] : null,
                                cropHeight: filled($data['crop_height'] ?? null) ? (int) $data['crop_height'] : null,
                                rotateDegrees: (int) ($data['rotate_degrees'] ?? 0),
                                focalX: (float) ($data['focal_x'] ?? 50),
                                focalY: (float) ($data['focal_y'] ?? 50),
                            );
                            Notification::make()->title('Desktop & Mobile WebP variants regenerated cleanly.')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title('Image Edit Failed')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('delete_asset')
                    ->label('Delete')
                    ->color('danger')
                    ->icon('heroicon-o-trash')
                    ->requiresConfirmation()
                    ->action(function (MediaAsset $record): void {
                        try {
                            app(MediaLibraryService::class)->deleteAsset(auth()->user(), $record);
                            Notification::make()->title('Media asset deleted.')->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title('Cannot Delete Referenced Asset')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMediaAssets::route('/'),
            'create' => Pages\CreateMediaAsset::route('/create'),
        ];
    }
}
