<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Forms\Support\ResponsiveImageFields;
use App\Filament\Resources\AwardRecognitionResource\Pages;
use App\Modules\Cms\Models\AwardRecognition;
use App\Modules\Cms\Support\SectionIconRegistry;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AwardRecognitionResource extends Resource
{
    protected static ?string $model = AwardRecognition::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-badge';

    protected static string|UnitEnum|null $navigationGroup = 'Website & SEO';

    protected static ?string $navigationLabel = 'Registrations & Recognitions';

    protected static ?string $modelLabel = 'Registration / Recognition';

    protected static ?string $pluralModelLabel = 'Registrations & Recognitions';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'subtitle'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var AwardRecognition $record */
        return [
            'Authority' => (string) ($record->subtitle ?: '—'),
            'Status' => $record->is_active ? 'Active' : 'Hidden',
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Registration / Recognition Details')
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(140)
                        ->placeholder('e.g. DTS Licensed Operator'),
                    TextInput::make('subtitle')
                        ->label('Issuing Authority / Subtitle')
                        ->maxLength(200)
                        ->placeholder('e.g. Department of Tourist Services Pakistan'),
                    Select::make('icon')
                        ->label('Built-in Icon (Used if no Logo Uploaded)')
                        ->options(SectionIconRegistry::options())
                        ->default('badge-check')
                        ->searchable(),
                    TextInput::make('link_url')
                        ->label('Official / Verification URL (Optional)')
                        ->url()
                        ->maxLength(255)
                        ->placeholder('https://...'),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('logo_image_url'))
                        ->label('Logo / Official Seal Image (Optional)')
                        ->disk('uploads')
                        ->directory('awards/logos')
                        ->visibility('public')
                        ->imageEditor()
                        ->openable()
                        ->helperText('Optional PNG/SVG/WebP logo or seal. Overrides the icon when uploaded.')
                        ->columnSpanFull(),
                    TextInput::make('sort_order')
                        ->label('Display Order')
                        ->numeric()
                        ->default(0)
                        ->minValue(0),
                    Toggle::make('is_active')
                        ->label('Show on Homepage')
                        ->inline(false)
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (AwardRecognition $record): string => (string) ($record->subtitle ?: '')),
                TextColumn::make('link_url')
                    ->label('Link')
                    ->limit(35)
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAwardRecognitions::route('/'),
            'create' => Pages\CreateAwardRecognition::route('/create'),
            'edit' => Pages\EditAwardRecognition::route('/{record}/edit'),
        ];
    }
}
