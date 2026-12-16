<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VehicleBookingResource\Pages;
use App\Modules\Fleet\Models\VehicleBooking;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class VehicleBookingResource extends Resource
{
    protected static ?string $model = VehicleBooking::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Bookings & CRM';

    protected static ?string $navigationLabel = 'Vehicle Bookings';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'booking_reference';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['booking_reference', 'customer_name', 'customer_email', 'pickup_city'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var VehicleBooking $record */
        return [
            'Customer' => (string) $record->customer_name,
            'Pickup City' => (string) ($record->pickup_city ?: '—'),
            'Status' => VehicleBooking::STATUSES[$record->status] ?? (string) $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = VehicleBooking::query()
                ->where('status', VehicleBooking::STATUS_PENDING)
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
        return 'Pending car rental requests';
    }

    public static function form(Schema $schema): Schema
    {
        $recalculateDatesAndTotals = function (Get $get, Set $set): void {
            $pickupRaw = $get('pickup_date');
            $dropoffRaw = $get('dropoff_date');
            if ($pickupRaw && $dropoffRaw) {
                try {
                    $p = CarbonImmutable::parse($pickupRaw)->startOfDay();
                    $d = CarbonImmutable::parse($dropoffRaw)->startOfDay();
                    $days = max(1, (int) $p->diffInDays($d) + 1);
                    $set('days_count', $days);
                } catch (\Throwable) {
                    $days = max(1, (int) ($get('days_count') ?? 1));
                }
            } else {
                $days = max(1, (int) ($get('days_count') ?? 1));
            }

            $dailyPkr = (float) ($get('daily_rate_pkr') ?? 0);
            if ($dailyPkr > 0) {
                $set('estimated_total_pkr', number_format($dailyPkr * $days, 2, '.', ''));
            }

            $dailyUsd = (float) ($get('daily_rate_usd') ?? 0);
            if ($dailyUsd > 0) {
                $set('estimated_total_usd', number_format($dailyUsd * $days, 2, '.', ''));
            }
        };

        return $schema->components([
            Section::make('Booking & Vehicle Details')
                ->columns(3)
                ->schema([
                    TextInput::make('booking_reference')->disabled(),
                    Select::make('vehicle_id')
                        ->relationship('vehicle', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('status')
                        ->options(VehicleBooking::STATUSES)
                        ->required(),
                    DatePicker::make('pickup_date')
                        ->label('Pick-up Date')
                        ->live()
                        ->afterStateUpdated($recalculateDatesAndTotals)
                        ->required(),
                    DatePicker::make('dropoff_date')
                        ->label('Drop-off Date')
                        ->live()
                        ->afterStateUpdated($recalculateDatesAndTotals)
                        ->required(),
                    TextInput::make('days_count')
                        ->label('Total Days')
                        ->numeric()
                        ->minValue(1)
                        ->live(onBlur: true)
                        ->afterStateUpdated($recalculateDatesAndTotals)
                        ->required(),
                    TextInput::make('passengers')
                        ->label('Passengers')
                        ->numeric()
                        ->minValue(1)
                        ->required(),
                    Select::make('fuel_mode')
                        ->options(VehicleBooking::FUEL_MODES)
                        ->required(),
                    Select::make('currency')
                        ->options(['PKR' => 'PKR', 'USD' => 'USD'])
                        ->default('PKR')
                        ->required(),
                    TextInput::make('daily_rate_pkr')
                        ->label('Daily Rate (PKR)')
                        ->numeric()
                        ->minValue(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated($recalculateDatesAndTotals),
                    TextInput::make('estimated_total_pkr')
                        ->label('Total Amount (PKR)')
                        ->numeric()
                        ->minValue(0),
                    TextInput::make('daily_rate_usd')
                        ->label('Daily Rate (USD)')
                        ->numeric()
                        ->minValue(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated($recalculateDatesAndTotals),
                    TextInput::make('estimated_total_usd')
                        ->label('Total Amount (USD)')
                        ->numeric()
                        ->minValue(0),
                ]),

            Section::make('Customer & Route Details')
                ->description('Invoice PDF and confirmation emails are sent directly to Customer Email.')
                ->columns(3)
                ->schema([
                    TextInput::make('customer_name')->required()->maxLength(160),
                    TextInput::make('customer_email')->email()->required()->maxLength(191),
                    TextInput::make('customer_phone')->required()->maxLength(40),
                    TextInput::make('pickup_city')->required()->maxLength(120),
                    TextInput::make('route_notes')->maxLength(255)->columnSpan(2),
                    Textarea::make('special_requests')->rows(2)->columnSpanFull(),
                    Textarea::make('admin_notes')->label('Fleet Coordinator Notes')->rows(3)->columnSpanFull(),
                    Toggle::make('generate_invoice_and_email')
                        ->label('Generate / Revise Invoice PDF & Email Customer on Save')
                        ->helperText('When enabled, saving issues (or revises) an official invoice and emails the PDF to Customer Email.')
                        ->default(true)
                        ->dehydrated(false)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_reference')->badge()->color('warning')->searchable(),
                TextColumn::make('vehicle.name')->label('Vehicle')->searchable()->sortable(),
                TextColumn::make('customer_name')->searchable(),
                TextColumn::make('customer_email')->label('Email')->searchable()->toggleable(),
                TextColumn::make('customer_phone')->label('Phone')->searchable(),
                TextColumn::make('pickup_date')->date()->sortable(),
                TextColumn::make('days_count')->label('Days'),
                TextColumn::make('fuel_mode')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => $state === 'with_fuel' ? 'With Fuel' : 'Without Fuel'),
                TextColumn::make('estimated_total_pkr')
                    ->label('Est. Total')
                    ->formatStateUsing(fn ($state, VehicleBooking $record): string => $state ? 'PKR '.number_format((float) $state, 0) : 'Quote'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        VehicleBooking::STATUS_CONFIRMED => 'success',
                        VehicleBooking::STATUS_COMPLETED => 'info',
                        VehicleBooking::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options(VehicleBooking::STATUSES),
                SelectFilter::make('fuel_mode')->options(VehicleBooking::FUEL_MODES),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVehicleBookings::route('/'),
            'edit' => Pages\EditVehicleBooking::route('/{record}/edit'),
        ];
    }
}
