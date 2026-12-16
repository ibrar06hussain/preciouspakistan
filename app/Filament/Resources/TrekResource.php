<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Components\JoditEditor;
use App\Filament\Forms\Support\ResponsiveImageFields;
use App\Filament\Resources\TrekResource\Pages;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Tours\Models\Tour;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class TrekResource extends Resource
{
    protected static ?string $model = Tour::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog & Fleet';

    protected static ?string $navigationLabel = 'Treks';

    protected static ?string $modelLabel = 'Trek';

    protected static ?string $pluralModelLabel = 'Treks';

    protected static ?string $slug = 'treks';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'code', 'slug'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Tour $record */
        return [
            'Code' => (string) ($record->code ?: '—'),
            'Grade' => Tour::TREK_GRADES[$record->trek_grade] ?? 'Trekking',
            'Status' => ucfirst((string) $record->status),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('category', 'trekking');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('TrekWizard')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('1. Trek Basics & Grade')
                        ->icon('heroicon-o-flag')
                        ->schema([
                            Section::make('Core Trek Details')
                                ->description('Enter the trek title to auto-generate the URL slug and Trek Code. Package Tiers & Hotels are hidden for treks.')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Trek Title')
                                        ->required()
                                        ->maxLength(191)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (?string $state, Set $set, Get $get): void {
                                            if (blank($state)) {
                                                return;
                                            }
                                            if (blank($get('slug'))) {
                                                $set('slug', Str::slug($state));
                                            }
                                            if (blank($get('code'))) {
                                                $set('code', 'TRK-'.strtoupper(Str::substr(Str::slug($state, ''), 0, 6)).'-'.random_int(10, 99));
                                            }
                                        })
                                        ->columnSpanFull(),
                                    TextInput::make('slug')->label('URL Slug')->required()->maxLength(191)->unique(ignoreRecord: true),
                                    TextInput::make('code')->label('Trek Code')->required()->maxLength(40)->unique(ignoreRecord: true)->placeholder('TRK-RAKA-07'),
                                    Select::make('trek_grade')
                                        ->label('Trek Grade (Controls Menu & Filter Grouping)')
                                        ->options(Tour::TREK_GRADES)
                                        ->default('easy_to_moderate')
                                        ->required()
                                        ->live()
                                        ->afterStateUpdated(function (?string $state, Set $set): void {
                                            $mapped = match ($state) {
                                                'easy_to_moderate' => 'moderate',
                                                'moderate_to_hard' => 'challenging',
                                                'hard_to_technical' => 'expedition',
                                                default => 'moderate',
                                            };
                                            $set('difficulty', $mapped);
                                        }),
                                    Select::make('difficulty')
                                        ->label('Technical Difficulty')
                                        ->options(Tour::DIFFICULTIES)
                                        ->default('moderate')
                                        ->required(),
                                    TextInput::make('max_altitude')->label('Max Altitude (Optional)')->maxLength(80)->placeholder('e.g. 4,650m / 15,255 ft'),
                                    TextInput::make('best_season')->label('Best Trekking Season')->maxLength(120)->placeholder('e.g. June – September'),
                                    TextInput::make('duration_days')->label('Days')->numeric()->required()->minValue(1)->maxValue(60)->default(7),
                                    TextInput::make('duration_nights')->label('Nights')->numeric()->required()->minValue(0)->maxValue(60)->default(6),
                                    TextInput::make('min_guests')->label('Min Trekkers')->numeric()->required()->minValue(1)->default(2),
                                    TextInput::make('max_guests')->label('Max Trekkers')->numeric()->required()->minValue(1)->maxValue(50)->default(12),
                                    TextInput::make('pickup_location')->label('Starting Point / Pickup')->maxLength(180)->placeholder('Islamabad / Skardu / Gilgit'),
                                    TextInput::make('dropoff_location')->label('Ending Point / Dropoff')->maxLength(180)->placeholder('Islamabad'),
                                    Select::make('destination_ids')
                                        ->label('Regions & Valleys')
                                        ->multiple()
                                        ->options(fn (): array => Destination::query()->orderBy('name')->pluck('name', 'id')->all())
                                        ->searchable()
                                        ->preload()
                                        ->columnSpanFull(),
                                    Textarea::make('summary')->label('Short Trek Summary')->rows(3)->required()->columnSpanFull(),
                                    JoditEditor::make('description_html')
                                        ->label('Full Trek Overview & Route Notes')
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('2. Pricing & Quote Settings')
                        ->icon('heroicon-o-currency-dollar')
                        ->schema([
                            Section::make('Indicative Trek Pricing')
                                ->description('Treks show a clean Trek Quick Facts & Custom Quote card publicly (no price calculator or hotel tiers). Leave prices blank or choose Custom Quotation to show "Request Quote".')
                                ->columns(3)
                                ->schema([
                                    Select::make('pricing_model')
                                        ->options(Tour::PRICING_MODELS)
                                        ->default(Tour::PRICING_CUSTOM_QUOTE)
                                        ->required(),
                                    TextInput::make('base_price_usd')->label('Starting Price (USD)')->numeric()->minValue(1),
                                    TextInput::make('base_price_pkr')->label('Starting Price (PKR)')->numeric()->minValue(1),
                                    TagsInput::make('languages')->default(['English', 'Urdu'])->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('3. Day-by-Day Trail Itinerary')
                        ->icon('heroicon-o-list-bullet')
                        ->schema([
                            Section::make('Trail Schedule')
                                ->description('Add each trekking day sequentially from Day 1 to total days.')
                                ->schema([
                                    Repeater::make('itinerary_days')
                                        ->label('Trekking Days')
                                        ->reorderable()
                                        ->collapsible()
                                        ->itemLabel(fn (array $state): string => 'Day '.($state['day_number'] ?? '?').': '.($state['title'] ?? 'Untitled'))
                                        ->schema([
                                            TextInput::make('day_number')->numeric()->required()->minValue(1),
                                            TextInput::make('title')->required()->maxLength(191),
                                            Select::make('destination_id')
                                                ->label('Camp / Stop Location')
                                                ->options(fn (): array => Destination::query()->orderBy('name')->pluck('name', 'id')->all())
                                                ->searchable()
                                                ->nullable(),
                                            TextInput::make('meals_included')->maxLength(120)->placeholder('Breakfast, Lunch, Dinner'),
                                            TextInput::make('altitude_meters')->label('Camp Altitude (m)')->numeric()->minValue(0),
                                            TextInput::make('travel_distance_km')->label('Trail Distance (km)')->numeric()->minValue(0),
                                            JoditEditor::make('description_html')
                                                ->label('Trail Notes')
                                                ->minHeight(150)
                                                ->columnSpanFull(),
                                        ])
                                        ->columns(3),
                                ]),
                        ]),

                    Tab::make('4. Media & Highlights')
                        ->icon('heroicon-o-photo')
                        ->schema([
                            ResponsiveImageFields::section('tours', 'hero_image_url', 'hero_image_mobile_url', true, 'Trek Cover Photos (Desktop & Mobile)'),
                            Section::make('Trail Highlights, Inclusions, Exclusions & FAQs')
                                ->schema([
                                    TagsInput::make('highlights')->label('Trail Highlights'),
                                    TagsInput::make('inclusions')->label('Included (Guides, Porters, Permits, Camps)'),
                                    TagsInput::make('exclusions')->label('Not Included'),
                                    Repeater::make('faqs')
                                        ->label('Trek FAQs')
                                        ->collapsible()
                                        ->schema([
                                            TextInput::make('question')->required()->maxLength(240),
                                            Textarea::make('answer_html')->label('Answer')->rows(3)->required(),
                                        ]),
                                ]),
                        ]),

                    Tab::make('5. Publishing & SEO')
                        ->icon('heroicon-o-globe-alt')
                        ->schema([
                            Section::make('Visibility & SEO Metadata')
                                ->columns(2)
                                ->schema([
                                    Toggle::make('is_featured')->label('Show in Popular Treks on Home Page'),
                                    Toggle::make('is_sample_content')->label('Sample / Demo Content')->default(false),
                                    TextInput::make('seo_title')->maxLength(180),
                                    TextInput::make('canonical_url')->maxLength(255),
                                    Textarea::make('seo_description')->rows(2)->maxLength(320)->columnSpanFull(),
                                    Toggle::make('noindex')->label('Hide from Search Engines (noindex)'),
                                ]),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->badge()->color('gray')->searchable(),
                TextColumn::make('title')->searchable()->sortable()->limit(45),
                TextColumn::make('trek_grade')
                    ->label('Trek Grade')
                    ->badge()
                    ->color('warning')
                    ->state(fn (Tour $record): string => $record->trekGradeLabel()),
                TextColumn::make('duration_days')
                    ->label('Duration')
                    ->formatStateUsing(fn (int $state, Tour $record): string => "{$state}D / {$record->duration_nights}N"),
                TextColumn::make('max_altitude')->label('Max Altitude')->placeholder('—'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Tour::STATUS_PUBLISHED => 'success',
                        Tour::STATUS_ARCHIVED => 'danger',
                        default => 'warning',
                    }),
                IconColumn::make('is_featured')->label('Popular')->boolean(),
            ])
            ->filters([
                SelectFilter::make('trek_grade')->label('Trek Grade')->options(Tour::TREK_GRADES),
                SelectFilter::make('status')->options([
                    Tour::STATUS_DRAFT => 'Draft',
                    Tour::STATUS_PUBLISHED => 'Published',
                    Tour::STATUS_ARCHIVED => 'Archived',
                ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTreks::route('/'),
            'create' => Pages\CreateTrek::route('/create'),
            'edit' => Pages\EditTrek::route('/{record}/edit'),
        ];
    }
}
