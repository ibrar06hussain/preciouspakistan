<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Forms\Support\ResponsiveImageFields;
use App\Filament\Resources\TravellerReviewResource\Pages;
use App\Modules\Communications\Models\TravellerReview;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TravellerReviewResource extends Resource
{
    protected static ?string $model = TravellerReview::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-star';

    protected static string|UnitEnum|null $navigationGroup = 'Bookings & CRM';

    protected static ?string $navigationLabel = 'Traveller Reviews';

    protected static ?string $modelLabel = 'Traveller Review';

    protected static ?string $pluralModelLabel = 'Traveller Reviews';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'traveler_name';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['traveler_name', 'traveler_origin', 'trip_name', 'feedback'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var TravellerReview $record */
        return [
            'Rating' => str_repeat('★', max(1, min(5, (int) $record->rating))).' ('.$record->rating.'/5)',
            'Trip' => (string) ($record->trip_name ?: '—'),
            'Status' => TravellerReview::STATUSES[$record->status] ?? ucfirst((string) $record->status),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = TravellerReview::query()
                ->where('status', TravellerReview::STATUS_PENDING)
                ->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pending traveller reviews awaiting approval';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Traveller Details & Feedback')
                ->columns(2)
                ->schema([
                    TextInput::make('traveler_name')
                        ->label('Traveller Name')
                        ->required()
                        ->maxLength(120),
                    TextInput::make('traveler_origin')
                        ->label('Country / City')
                        ->maxLength(120)
                        ->placeholder('e.g. London, UK or Lahore, Pakistan'),
                    TextInput::make('trip_name')
                        ->label('Tour / Trek Taken')
                        ->maxLength(160)
                        ->placeholder('e.g. 7-Day Hunza & Attabad Scenic Tour'),
                    TextInput::make('traveler_email')
                        ->label('Email (Private — Never Shown Publicly)')
                        ->email()
                        ->maxLength(160),
                    Select::make('rating')
                        ->label('Star Rating')
                        ->options([
                            5 => '★★★★★ (5 / 5 — Excellent)',
                            4 => '★★★★☆ (4 / 5 — Great)',
                            3 => '★★★☆☆ (3 / 5 — Good)',
                            2 => '★★☆☆☆ (2 / 5 — Fair)',
                            1 => '★☆☆☆☆ (1 / 5 — Poor)',
                        ])
                        ->default(5)
                        ->required(),
                    DateTimePicker::make('reviewed_at')
                        ->label('Review Date')
                        ->seconds(false)
                        ->default(now()),
                    Textarea::make('feedback')
                        ->label('Feedback Message')
                        ->rows(4)
                        ->required()
                        ->maxLength(1200)
                        ->columnSpanFull(),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('avatar_url'))
                        ->label('Traveller Photo / Avatar (Optional)')
                        ->disk('uploads')
                        ->directory('reviews/avatars')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1', null])
                        ->openable()
                        ->columnSpanFull(),
                ]),

            Section::make('Moderation & Homepage Display')
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->options(TravellerReview::STATUSES)
                        ->default(TravellerReview::STATUS_APPROVED)
                        ->required(),
                    Toggle::make('is_featured')
                        ->label('Feature First in Homepage Slider')
                        ->inline(false)
                        ->default(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('traveler_name')
                    ->label('Traveller')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (TravellerReview $record): string => trim(implode(' · ', array_filter([$record->traveler_origin, $record->trip_name])))),
                TextColumn::make('rating')
                    ->label('Stars')
                    ->sortable()
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', max(1, min(5, $state))).str_repeat('☆', max(0, 5 - $state)))
                    ->color('warning'),
                TextColumn::make('feedback')
                    ->limit(60)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        TravellerReview::STATUS_APPROVED => 'success',
                        TravellerReview::STATUS_REJECTED => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('reviewed_at')
                    ->label('Date')
                    ->date('M j, Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(TravellerReview::STATUSES),
                SelectFilter::make('rating')->options([
                    5 => '5 Stars',
                    4 => '4 Stars',
                    3 => '3 Stars',
                    2 => '2 Stars',
                    1 => '1 Star',
                ]),
                TernaryFilter::make('is_featured')->label('Featured'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (TravellerReview $record): bool => $record->status !== TravellerReview::STATUS_APPROVED)
                    ->action(function (TravellerReview $record): void {
                        $record->update([
                            'status' => TravellerReview::STATUS_APPROVED,
                            'approved_by' => auth()->id(),
                        ]);
                        Notification::make()->title('Review approved and published')->success()->send();
                    }),
                Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (TravellerReview $record): bool => $record->status === TravellerReview::STATUS_PENDING)
                    ->action(function (TravellerReview $record): void {
                        $record->update([
                            'status' => TravellerReview::STATUS_REJECTED,
                            'approved_by' => auth()->id(),
                        ]);
                        Notification::make()->title('Review rejected')->warning()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTravellerReviews::route('/'),
            'create' => Pages\CreateTravellerReview::route('/create'),
            'edit' => Pages\EditTravellerReview::route('/{record}/edit'),
        ];
    }
}
