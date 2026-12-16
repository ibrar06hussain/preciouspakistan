<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InquiryResource\Pages;
use App\Modules\Communications\Models\Inquiry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static string|UnitEnum|null $navigationGroup = 'Bookings & CRM';

    protected static ?string $navigationLabel = 'Customer Inquiries';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['reference_code', 'name', 'email', 'phone'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Inquiry $record */
        return [
            'Reference' => (string) ($record->reference_code ?: '—'),
            'Email' => (string) $record->email,
            'Status' => Inquiry::STATUSES[$record->status] ?? (string) $record->status,
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $count = Inquiry::query()
                ->where('status', Inquiry::STATUS_NEW)
                ->count();

            return $count > 0 ? (string) $count : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'New customer inquiries awaiting response';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Inquiry Details')
                ->columns(3)
                ->schema([
                    TextInput::make('reference_code')->disabled(),
                    TextInput::make('name')->disabled(),
                    TextInput::make('email')->disabled(),
                    TextInput::make('phone')->disabled(),
                    TextInput::make('preferred_dates')->disabled(),
                    TextInput::make('source_page')->disabled(),
                    Textarea::make('message')->rows(4)->columnSpanFull()->disabled(),
                ]),

            Section::make('Inquiry Follow-Up')
                ->columns(2)
                ->schema([
                    Select::make('status')->options(Inquiry::STATUSES)->required(),
                    Textarea::make('staff_notes')->rows(4)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('reference_code')->searchable()->sortable(),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('source_page')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(Inquiry::STATUSES),
            ])
            ->recordActions([
                Action::make('convert_to_booking')
                    ->label('Convert to Booking')
                    ->icon('heroicon-o-document-plus')
                    ->color('warning')
                    ->url(fn (Inquiry $record): string => BookingResource::getUrl('create', ['inquiry_id' => $record->id])),
                EditAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInquiries::route('/'),
            'edit' => Pages\EditInquiry::route('/{record}/edit'),
        ];
    }
}
