<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Components\JoditEditor;
use App\Filament\Forms\Support\ResponsiveImageFields;
use App\Filament\Resources\TourResource\Pages;
use App\Modules\Destinations\Models\Destination;
use App\Modules\Hotels\Models\Hotel;
use App\Modules\Hotels\Models\HotelRoomType;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Models\TourDeparture;
use App\Modules\Tours\Models\TourPackageTier;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class TourResource extends Resource
{
    protected static ?string $model = Tour::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|UnitEnum|null $navigationGroup = 'Catalog & Fleet';

    protected static ?string $navigationLabel = 'Tour Packages';

    protected static ?int $navigationSort = 1;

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
            'Category' => Tour::CATEGORIES[$record->category] ?? ucfirst((string) $record->category),
            'Status' => ucfirst((string) $record->status),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('category', '!=', 'trekking');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('TourPackageWizard')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('1. Tour Basics')
                        ->icon('heroicon-o-information-circle')
                        ->schema([
                            Section::make('Core Tour Package Details')
                                ->description('Enter the title to auto-generate the URL slug and Tour Code.')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('title')
                                        ->label('Tour Title')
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
                                                $set('code', 'PP-'.strtoupper(Str::substr(Str::slug($state, ''), 0, 6)).'-'.random_int(10, 99));
                                            }
                                        })
                                        ->columnSpanFull(),
                                    TextInput::make('slug')->label('URL Slug')->required()->maxLength(191)->unique(ignoreRecord: true),
                                    TextInput::make('code')->label('Tour Code')->required()->maxLength(40)->unique(ignoreRecord: true)->placeholder('PP-HUNZA-07'),
                                    Select::make('category')->label('Primary Tour Category')->options(Tour::TOUR_ONLY_CATEGORIES)->default('sightseeing')->required(),
                                    Select::make('difficulty')->label('Pace / Difficulty')->options(Tour::DIFFICULTIES)->default('easy')->required(),
                                    CheckboxList::make('tour_categories')
                                        ->label('Tour Categories (Menus & Category Pages)')
                                        ->options(Tour::TOUR_ONLY_CATEGORIES)
                                        ->columns(3)
                                        ->columnSpanFull()
                                        ->helperText('Select all categories where this tour should appear (e.g. Family Tour, Corporate Tours, Luxury Tours, Religious Tours, Historical Tours).'),
                                    TextInput::make('duration_days')->label('Days')->numeric()->required()->minValue(1)->maxValue(60)->default(5),
                                    TextInput::make('duration_nights')->label('Nights')->numeric()->required()->minValue(0)->maxValue(60)->default(4),
                                    TextInput::make('min_guests')->label('Min Guests')->numeric()->required()->minValue(1)->default(1),
                                    TextInput::make('max_guests')->label('Max Guests')->numeric()->required()->minValue(1)->maxValue(100)->default(14),
                                    TextInput::make('pickup_location')->maxLength(180)->placeholder('Islamabad International Airport (ISB)'),
                                    TextInput::make('dropoff_location')->maxLength(180)->placeholder('Islamabad'),
                                    Select::make('destination_ids')
                                        ->label('Pakistan Destinations Covered')
                                        ->multiple()
                                        ->options(fn (): array => Destination::query()->orderBy('name')->pluck('name', 'id')->all())
                                        ->searchable()
                                        ->preload()
                                        ->columnSpanFull(),
                                    Textarea::make('summary')->label('Short Card Summary')->rows(3)->required()->columnSpanFull(),
                                    JoditEditor::make('description_html')
                                        ->label('Full Tour Overview')
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('2. Package Tiers & Pricing')
                        ->icon('heroicon-o-currency-dollar')
                        ->schema([
                            Section::make('Package Offers / Tiers (Deluxe, Luxury, Premium)')
                                ->description('Configure fixed per-person pricing for Deluxe, Luxury, and Premium tiers, plus extra-room and By-Air flight supplements.')
                                ->schema([
                                    Repeater::make('package_tiers')
                                        ->label('Package Tiers')
                                        ->collapsible()
                                        ->itemLabel(fn (array $state): string => ($state['label'] ?? TourPackageTier::TIERS[$state['tier_key'] ?? ''] ?? 'New Tier').(filled($state['price_per_person_pkr'] ?? null) ? ' — PKR '.number_format((float) $state['price_per_person_pkr']) : ''))
                                        ->schema([
                                            Select::make('tier_key')->label('Tier')->options(TourPackageTier::TIERS)->required(),
                                            TextInput::make('label')->label('Display Label')->required()->maxLength(64)->placeholder('Deluxe'),
                                            TextInput::make('tagline')->label('Short Tagline')->maxLength(180)->placeholder('3–4★ Comfort Stays & Private Sedan'),
                                            TextInput::make('price_per_person_pkr')->label('Per-Person Price (PKR)')->numeric()->minValue(1)->required(),
                                            TextInput::make('price_per_person_usd')->label('Per-Person Price (USD)')->numeric()->minValue(1),
                                            TextInput::make('included_vehicle_label')->label('Included Vehicle Class')->maxLength(140)->placeholder('Private 4x4 / Sedan (Driver Included)'),
                                            TextInput::make('extra_room_supplement_pkr')->label('Extra Room Supplement (PKR)')->numeric()->minValue(0)->default(0),
                                            TextInput::make('extra_room_supplement_usd')->label('Extra Room Supplement (USD)')->numeric()->minValue(0)->default(0),
                                            TextInput::make('flight_supplement_pkr')->label('By-Air Flight Supplement / Person (PKR)')->numeric()->minValue(0)->default(0),
                                            TextInput::make('flight_supplement_usd')->label('By-Air Flight Supplement / Person (USD)')->numeric()->minValue(0)->default(0),
                                            Toggle::make('is_active')->label('Active')->default(true),
                                            TagsInput::make('highlights')->label('Tier Highlights')->columnSpanFull(),
                                        ])
                                        ->columns(3),
                                ]),

                            Section::make('Base Pricing & Service Options')
                                ->columns(3)
                                ->collapsed()
                                ->schema([
                                    Select::make('pricing_model')->options(Tour::PRICING_MODELS)->default(Tour::PRICING_PER_PERSON)->required(),
                                    TextInput::make('base_price_pkr')->label('Base Price (PKR)')->numeric()->minValue(1),
                                    TextInput::make('base_price_usd')->label('Base Price (USD)')->numeric()->minValue(1),
                                    TextInput::make('booking_lead_days')->numeric()->minValue(0)->default(2),
                                    TextInput::make('booking_window_days')->numeric()->minValue(1)->default(365),
                                    TagsInput::make('languages')->default(['English', 'Urdu']),
                                    Toggle::make('includes_base_accommodation')->label('Base Price Includes Lodging')->default(true),
                                    Toggle::make('requires_company_vehicle')->label('Requires Company Vehicle')->default(true),
                                    Toggle::make('supports_hotel_selection')->label('Allow Tour-Only Hotel Choice')->default(true),
                                    Toggle::make('supports_nomad_addon')->label('Digital Nomad Add-On Eligible'),
                                    Toggle::make('supports_flight_option')->label('Enable By-Air (Flight) Option'),
                                    TagsInput::make('departure_cities')
                                        ->label('Departure Cities (e.g. Islamabad, Lahore, Karachi)')
                                        ->placeholder('Add departure city')
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('3. Day-by-Day & Hotels')
                        ->icon('heroicon-o-building-office-2')
                        ->schema([
                            Section::make('Day-by-Day Itinerary & Per-Day Hotel Options')
                                ->description('Add each day sequentially (Day 1 to total days) and assign Deluxe / Luxury / Premium hotels per night.')
                                ->schema([
                                    Repeater::make('itinerary_days')
                                        ->label('Itinerary Days')
                                        ->reorderable()
                                        ->collapsible()
                                        ->itemLabel(fn (array $state): string => 'Day '.($state['day_number'] ?? '?').': '.($state['title'] ?? 'Untitled'))
                                        ->schema([
                                            TextInput::make('day_number')->numeric()->required()->minValue(1),
                                            TextInput::make('title')->required()->maxLength(191),
                                            Select::make('destination_id')
                                                ->label('Primary Stop Destination')
                                                ->options(fn (): array => Destination::query()->orderBy('name')->pluck('name', 'id')->all())
                                                ->searchable()
                                                ->nullable(),
                                            TextInput::make('meals_included')->maxLength(120)->placeholder('Breakfast, Dinner'),
                                            TextInput::make('altitude_meters')->numeric()->minValue(0),
                                            TextInput::make('travel_distance_km')->numeric()->minValue(0),
                                            JoditEditor::make('description_html')
                                                ->label('Day Details')
                                                ->minHeight(160)
                                                ->columnSpanFull(),
                                            Repeater::make('day_hotels')
                                                ->label('Hotel Options for This Night (by Package Tier)')
                                                ->collapsible()
                                                ->defaultItems(0)
                                                ->schema([
                                                    Select::make('tier_key')->label('Package Tier')->options(TourPackageTier::TIERS)->required(),
                                                    Select::make('hotel_id')
                                                        ->label('Hotel')
                                                        ->options(fn (): array => Hotel::query()->where('status', 'active')->orderBy('name')->pluck('name', 'id')->all())
                                                        ->searchable()
                                                        ->reactive()
                                                        ->afterStateUpdated(fn (Set $set) => $set('room_type_id', null))
                                                        ->required(),
                                                    Select::make('room_type_id')
                                                        ->label('Room Type (Optional)')
                                                        ->options(function (Get $get): array {
                                                            $hotelId = $get('hotel_id');
                                                            if (! $hotelId) {
                                                                return [];
                                                            }

                                                            return HotelRoomType::query()
                                                                ->where('hotel_id', (int) $hotelId)
                                                                ->where('is_active', true)
                                                                ->orderBy('name')
                                                                ->pluck('name', 'id')
                                                                ->all();
                                                        })
                                                        ->disabled(fn (Get $get): bool => blank($get('hotel_id')))
                                                        ->placeholder('Select a hotel first')
                                                        ->searchable()
                                                        ->nullable(),
                                                    Toggle::make('is_primary')->label('Primary Hotel for Tier')->default(true),
                                                    TextInput::make('notes')->label('Stay Note')->maxLength(255)->columnSpan(2),
                                                ])
                                                ->columns(3)
                                                ->columnSpanFull(),
                                        ])
                                        ->columns(3),
                                ]),

                            Section::make('Overnight Tour Stays & Scheduled Departures')
                                ->collapsed()
                                ->schema([
                                    Repeater::make('stays')
                                        ->label('Overnight Stays')
                                        ->schema([
                                            Select::make('destination_id')
                                                ->label('Overnight Destination')
                                                ->options(fn (): array => Destination::query()->orderBy('name')->pluck('name', 'id')->all())
                                                ->required()
                                                ->searchable(),
                                            TextInput::make('check_in_day')->numeric()->required()->minValue(1),
                                            TextInput::make('nights_count')->numeric()->required()->minValue(1)->default(1),
                                            TextInput::make('notes')->maxLength(255),
                                        ])
                                        ->columns(4),

                                    Repeater::make('departures')
                                        ->label('Scheduled Group Departures')
                                        ->schema([
                                            TextInput::make('departure_code')->maxLength(64)->placeholder('Auto-generated if blank'),
                                            DatePicker::make('start_date')->required(),
                                            DatePicker::make('end_date')->required(),
                                            TextInput::make('capacity')->numeric()->required()->minValue(1)->default(12),
                                            Select::make('status')->options([
                                                TourDeparture::STATUS_OPEN => 'Open',
                                                TourDeparture::STATUS_FULL => 'Full',
                                                TourDeparture::STATUS_CLOSED => 'Closed',
                                                TourDeparture::STATUS_CANCELLED => 'Cancelled',
                                            ])->default(TourDeparture::STATUS_OPEN),
                                            TextInput::make('price_override_pkr')->numeric()->minValue(1),
                                            TextInput::make('price_override_usd')->numeric()->minValue(1),
                                            TextInput::make('notes')->maxLength(255),
                                        ])
                                        ->columns(4),
                                ]),
                        ]),

                    Tab::make('4. Media & Highlights')
                        ->icon('heroicon-o-photo')
                        ->schema([
                            ResponsiveImageFields::section('tours', 'hero_image_url', 'hero_image_mobile_url', true, 'Tour Package Photos (Desktop & Mobile)'),
                            Section::make('Highlights, Inclusions, Exclusions & FAQs')
                                ->schema([
                                    TagsInput::make('highlights')->label('Key Highlights'),
                                    TagsInput::make('inclusions')->label('Included in Package'),
                                    TagsInput::make('exclusions')->label('Not Included'),
                                    JoditEditor::make('cancellation_policy_html')->label('Cancellation & Booking Policy')->minHeight(160),
                                    Repeater::make('faqs')
                                        ->label('Tour FAQs')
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
                            Section::make('Visibility & Search Engine Metadata')
                                ->columns(2)
                                ->schema([
                                    Toggle::make('is_featured')->label('Featured on Home Page'),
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
                TextColumn::make('category')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (string $state): string => Tour::TOUR_ONLY_CATEGORIES[$state] ?? ucfirst($state)),
                TextColumn::make('duration_days')
                    ->label('Duration')
                    ->formatStateUsing(fn (int $state, Tour $record): string => "{$state}D / {$record->duration_nights}N"),
                TextColumn::make('pricing_display')
                    ->label('Starting Price')
                    ->state(fn (Tour $record): string => $record->displayPrice('PKR')),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Tour::STATUS_PUBLISHED => 'success',
                        Tour::STATUS_ARCHIVED => 'danger',
                        default => 'warning',
                    }),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    Tour::STATUS_DRAFT => 'Draft',
                    Tour::STATUS_PUBLISHED => 'Published',
                    Tour::STATUS_ARCHIVED => 'Archived',
                ]),
                SelectFilter::make('category')->options(Tour::TOUR_ONLY_CATEGORIES),
                TernaryFilter::make('is_featured')->label('Featured'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTours::route('/'),
            'create' => Pages\CreateTour::route('/create'),
            'edit' => Pages\EditTour::route('/{record}/edit'),
        ];
    }
}
