<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BookingResource\Pages;
use App\Modules\Booking\Models\Booking;
use App\Modules\Booking\Services\BookingWorkflowService;
use App\Modules\Tours\Models\Tour;
use App\Modules\Tours\Models\TourPackageTier;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use RuntimeException;
use UnitEnum;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Bookings & CRM';

    protected static ?string $navigationLabel = 'Tour & Trek Bookings';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'booking_reference';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['booking_reference', 'customer_name', 'customer_email', 'customer_phone'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Booking $record */
        return [
            'Customer' => (string) $record->customer_name,
            'Status' => Booking::BOOKING_STATUSES[$record->booking_status] ?? (string) $record->booking_status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Booking::query()
                ->whereIn('booking_status', [
                    Booking::STATUS_REQUESTED,
                    Booking::STATUS_PENDING_VERIFICATION,
                    Booking::STATUS_AWAITING_PAYMENT,
                ])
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
        return 'Pending tour & trek bookings needing action';
    }

    public static function canCreate(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        $recalcTotal = function (Get $get, Set $set): void {
            $subtotal = max(0, (float) ($get('subtotal') ?? 0));
            $discount = max(0, min($subtotal, (float) ($get('discount_amount') ?? 0)));
            $taxRate = max(0, (float) ($get('tax_rate_percent') ?? 0));
            $taxable = max(0, $subtotal - $discount);
            $tax = round($taxable * ($taxRate / 100), 2);
            $set('tax_amount', number_format($tax, 2, '.', ''));
            $set('total_amount', number_format($taxable + $tax, 2, '.', ''));
        };

        return $schema->components([
            Section::make('Tour / Trek & Booking Status')
                ->columns(3)
                ->schema([
                    TextInput::make('booking_reference')
                        ->label('Booking Reference')
                        ->default(fn (): string => 'PP-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)))
                        ->required()
                        ->maxLength(40)
                        ->unique(ignoreRecord: true),
                    Select::make('tour_id')
                        ->label('Tour or Trek Package')
                        ->options(fn (): array => Tour::query()
                            ->orderBy('category')
                            ->orderBy('title')
                            ->get()
                            ->mapWithKeys(fn (Tour $t): array => [
                                $t->id => ($t->isTrek() ? '[Trek] ' : '[Tour] ').$t->title,
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('booking_status')
                        ->options(Booking::BOOKING_STATUSES)
                        ->default(Booking::STATUS_CONFIRMED)
                        ->required(),
                    Select::make('payment_status')
                        ->options(Booking::PAYMENT_STATUSES)
                        ->default(Booking::PAYMENT_UNPAID)
                        ->required(),
                    DatePicker::make('start_date')
                        ->label('Start Date')
                        ->default(fn () => now()->addDays(7)->toDateString())
                        ->required(),
                    DatePicker::make('end_date')
                        ->label('End Date')
                        ->default(fn () => now()->addDays(11)->toDateString())
                        ->required(),
                ]),

            Section::make('Customer & Inquiry Email')
                ->description('Invoice PDF and booking updates are sent directly to the Customer Email below.')
                ->columns(3)
                ->schema([
                    TextInput::make('customer_name')->label('Customer Name')->required()->maxLength(160),
                    TextInput::make('customer_email')->label('Customer Email')->email()->required()->maxLength(191),
                    TextInput::make('customer_phone')->label('Phone / WhatsApp')->maxLength(40),
                ]),

            Section::make('Trip Configuration & Pricing')
                ->columns(4)
                ->schema([
                    TextInput::make('guests_count')->label('Guests / Trekkers')->numeric()->minValue(1)->maxValue(100)->default(2)->required(),
                    Select::make('package_tier')
                        ->label('Package Tier (Tours)')
                        ->options(array_merge(['' => 'None / Custom'], TourPackageTier::TIERS))
                        ->nullable(),
                    TextInput::make('rooms_count')->label('Rooms')->numeric()->minValue(1)->default(1),
                    Select::make('travel_mode')
                        ->label('Travel Mode')
                        ->options(['by_road' => 'By Road', 'by_air' => 'By Air'])
                        ->default('by_road'),
                    TextInput::make('departure_city')->label('Departure City')->maxLength(100)->placeholder('Islamabad'),
                    Select::make('currency')
                        ->options(['PKR' => 'PKR', 'USD' => 'USD'])
                        ->default('PKR')
                        ->required(),
                    TextInput::make('subtotal')
                        ->label('Subtotal')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated($recalcTotal)
                        ->required(),
                    TextInput::make('discount_amount')
                        ->label('Discount')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated($recalcTotal),
                    TextInput::make('tax_rate_percent')
                        ->label('Tax %')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated($recalcTotal),
                    TextInput::make('tax_amount')
                        ->label('Tax Amount')
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    TextInput::make('total_amount')
                        ->label('Total Amount')
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->required(),
                ]),

            Section::make('Notes & Invoice Dispatch')
                ->columns(2)
                ->schema([
                    Textarea::make('customer_notes')->label('Customer / Inquiry Notes')->rows(3),
                    Textarea::make('officer_notes')->label('Staff / Internal Notes')->rows(3),
                    Toggle::make('generate_invoice_and_email')
                        ->label('Generate / Revise Invoice PDF & Email Customer on Save')
                        ->helperText('When enabled, saving creates (or voids & revises) an issued invoice and sends it as a PDF email to Customer Email.')
                        ->default(true)
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Booking Overview')
                ->columns(3)
                ->schema([
                    TextEntry::make('booking_reference')->label('Reference'),
                    TextEntry::make('booking_status')->badge(),
                    TextEntry::make('payment_status')->badge(),
                    TextEntry::make('tour.title')->label('Tour / Trek'),
                    TextEntry::make('customer_name')->label('Customer'),
                    TextEntry::make('customer_email')->label('Email'),
                    TextEntry::make('customer_phone')->label('Phone'),
                    TextEntry::make('start_date')->date('d M Y'),
                    TextEntry::make('end_date')->date('d M Y'),
                    TextEntry::make('guests_count'),
                    TextEntry::make('currency'),
                    TextEntry::make('total_amount')->label('Total'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_reference')->searchable()->sortable()->copyable(),
                TextColumn::make('tour.title')->label('Tour / Trek')->searchable()->limit(28),
                TextColumn::make('tour.category')
                    ->label('Type')
                    ->badge()
                    ->color(fn (?string $state): string => $state === 'trekking' ? 'warning' : 'primary')
                    ->formatStateUsing(fn (?string $state): string => $state === 'trekking' ? 'Trek' : 'Tour'),
                TextColumn::make('customer_name')->searchable(),
                TextColumn::make('customer_email')->label('Email')->searchable()->toggleable(),
                TextColumn::make('start_date')->date('d M Y')->sortable(),
                TextColumn::make('booking_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Booking::STATUS_CONFIRMED => 'success',
                        Booking::STATUS_PENDING_VERIFICATION, Booking::STATUS_AWAITING_PAYMENT => 'warning',
                        Booking::STATUS_CANCELLED, Booking::STATUS_REFUND_REQUIRED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('payment_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Booking::PAYMENT_PAID => 'success',
                        Booking::PAYMENT_PARTIAL => 'warning',
                        Booking::PAYMENT_REFUND_PENDING, Booking::PAYMENT_REFUNDED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('total_amount')
                    ->formatStateUsing(fn ($state, Booking $record): string => "{$record->currency} ".number_format((float) $state, 2)),
            ])
            ->filters([
                SelectFilter::make('booking_status')->options(Booking::BOOKING_STATUSES),
                SelectFilter::make('payment_status')->options(Booking::PAYMENT_STATUSES),
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                Action::make('confirm')
                    ->label('Confirm Booking')
                    ->color('success')
                    ->icon('heroicon-o-check-circle')
                    ->visible(fn (Booking $record): bool => auth()->user()?->can('bookings.confirm') && $record->booking_status !== Booking::STATUS_CONFIRMED && $record->booking_status !== Booking::STATUS_CANCELLED)
                    ->form([
                        Textarea::make('officer_notes')->label('Confirmation Notes')->rows(2),
                    ])
                    ->action(function (Booking $record, array $data): void {
                        try {
                            app(BookingWorkflowService::class)->confirmBooking(auth()->user(), $record, $data['officer_notes'] ?? null);
                            Notification::make()->title("Booking {$record->booking_reference} confirmed.")->success()->send();
                        } catch (RuntimeException $e) {
                            Notification::make()->title('Cannot Confirm Booking')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn (Booking $record): bool => auth()->user()?->can('bookings.cancel') && $record->booking_status !== Booking::STATUS_CANCELLED)
                    ->form([
                        TextInput::make('reason')->required()->maxLength(250),
                    ])
                    ->action(function (Booking $record, array $data): void {
                        app(BookingWorkflowService::class)->cancelBooking(auth()->user(), $record, (string) $data['reason']);
                        Notification::make()->title('Booking cancelled and holds released.')->warning()->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'create' => Pages\CreateBooking::route('/create'),
            'edit' => Pages\EditBooking::route('/{record}/edit'),
            'view' => Pages\ViewBooking::route('/{record}'),
        ];
    }
}
