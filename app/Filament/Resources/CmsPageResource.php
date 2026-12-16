<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Support\CmsSectionSchema;
use App\Filament\Resources\CmsPageResource\Pages;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Support\ComponentRegistry;
use App\Shared\Support\DisplayTimezone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class CmsPageResource extends Resource
{
    protected static ?string $model = CmsPage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Website & SEO';

    protected static ?string $navigationLabel = 'Pages & Visual Builder';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'slug', 'seo_title'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var CmsPage $record */
        return [
            'URL' => $record->is_homepage ? '/' : '/'.$record->slug,
            'Status' => ucfirst((string) $record->status),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ViewField::make('draft_status_banner')
                ->view('filament.forms.cms-draft-banner')
                ->visibleOn('edit')
                ->columnSpanFull(),

            Tabs::make('Page Editor')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('1. Page Sections (Visual Builder)')
                        ->icon('heroicon-o-squares-2x2')
                        ->schema([
                            Repeater::make('sections')
                                ->label('Page Sections (Drag to Reorder, Click to Edit)')
                                ->reorderable()
                                ->cloneable()
                                ->collapsible()
                                ->collapsed()
                                ->addActionLabel('+ Add New Section')
                                ->itemLabel(function (array $state): string {
                                    $typeLabel = ComponentRegistry::COMPONENT_TYPES[$state['component_type'] ?? ''] ?? 'New Section';
                                    $heading = trim((string) ($state['config']['heading'] ?? $state['config']['text'] ?? ''));
                                    $titlePart = $heading !== '' ? ' — "'.mb_strimwidth($heading, 0, 40, '…').'"' : '';
                                    $hasIcon = filled($state['config']['icon'] ?? null) || filled($state['config']['icon_image_url'] ?? null);
                                    $iconPart = $hasIcon ? ' [Icon]' : '';
                                    $hiddenPart = ($state['is_visible'] ?? true) ? '' : ' [Hidden]';

                                    return $typeLabel.$titlePart.$iconPart.$hiddenPart;
                                })
                                ->schema(CmsSectionSchema::fields(includeLayoutHeader: true))
                                ->columns(2)
                                ->columnSpanFull(),
                        ]),

                    Tab::make('2. Page Title & URL')
                        ->icon('heroicon-o-link')
                        ->columns(2)
                        ->schema([
                            TextInput::make('title')
                                ->label('Page Title')
                                ->required()
                                ->maxLength(180),
                            TextInput::make('slug')
                                ->label('URL Path Slug')
                                ->required()
                                ->maxLength(191)
                                ->unique(ignoreRecord: true)
                                ->disabled(fn (?CmsPage $record): bool => $record !== null && $record->isSystemPage())
                                ->dehydrated()
                                ->helperText(fn (?CmsPage $record): string => $record !== null && $record->isSystemPage()
                                    ? 'System & Menu page URL is locked so public routes and navigation never break.'
                                    : 'Example: about, contact, faqs (no leading slash).'),
                            Toggle::make('is_homepage')
                                ->label('Set as Site Homepage (/)')
                                ->disabled(fn (?CmsPage $record): bool => $record !== null && $record->isSystemPage())
                                ->dehydrated(),
                        ]),

                    Tab::make('3. SEO & Search Engines')
                        ->icon('heroicon-o-magnifying-glass')
                        ->columns(2)
                        ->schema([
                            TextInput::make('seo_title')
                                ->label('SEO Title (Google Search Title)')
                                ->maxLength(180),
                            TextInput::make('canonical_url')
                                ->label('Canonical URL (Optional)')
                                ->maxLength(255),
                            Toggle::make('noindex')
                                ->label('Hide from Search Engines (Noindex)'),
                            Textarea::make('seo_description')
                                ->label('SEO Meta Description')
                                ->rows(3)
                                ->maxLength(320)
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('slug')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->formatStateUsing(fn (string $state, CmsPage $record): string => $record->is_homepage ? '/ ('.$state.')' : '/'.$state)
                    ->description(fn (CmsPage $record): ?string => $record->isSystemPage() ? 'System / Protected URL' : null),
                IconColumn::make('is_homepage')
                    ->label('Home')
                    ->boolean(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        CmsPage::STATUS_PUBLISHED => 'success',
                        CmsPage::STATUS_SCHEDULED => 'warning',
                        CmsPage::STATUS_ARCHIVED => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('published_at')
                    ->label('Published (PKT)')
                    ->formatStateUsing(fn ($state): string => DisplayTimezone::format($state))
                    ->placeholder('—'),
                TextColumn::make('updated_at')
                    ->label('Updated (PKT)')
                    ->formatStateUsing(fn ($state): string => DisplayTimezone::format($state))
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    CmsPage::STATUS_DRAFT => 'Draft',
                    CmsPage::STATUS_SCHEDULED => 'Scheduled',
                    CmsPage::STATUS_PUBLISHED => 'Published',
                    CmsPage::STATUS_ARCHIVED => 'Archived',
                ]),
            ])
            ->recordActions([
                Action::make('preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(fn (CmsPage $record): string => route('cms.pages.preview', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make()
                    ->visible(fn (CmsPage $record): bool => ! $record->isSystemPage()),
            ])
            ->defaultSort('id');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCmsPages::route('/'),
            'create' => Pages\CreateCmsPage::route('/create'),
            'edit' => Pages\EditCmsPage::route('/{record}/edit'),
        ];
    }
}
