<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Forms\Support\CmsSectionSchema;
use App\Filament\Resources\CmsPageSectionResource\Pages;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\CmsPageSection;
use App\Modules\Cms\Services\PageRendererService;
use App\Modules\Cms\Support\ComponentRegistry;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CmsPageSectionResource extends Resource
{
    protected static ?string $model = CmsPageSection::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-plus';

    protected static string|UnitEnum|null $navigationGroup = 'CMS & Content';

    protected static ?string $navigationLabel = 'Page Sections';

    protected static ?string $modelLabel = 'Page Section';

    protected static ?string $pluralModelLabel = 'Page Sections';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $activeVersionIds = CmsPage::query()
            ->selectRaw('COALESCE(published_version_id, draft_version_id) as active_version_id')
            ->pluck('active_version_id')
            ->filter()
            ->values()
            ->all();

        return parent::getEloquentQuery()
            ->with('version.page')
            ->whereIn('page_version_id', $activeVersionIds === [] ? [-1] : $activeVersionIds);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Target Page & Placement')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    Select::make('page_id')
                        ->label('Target Page')
                        ->options(fn (): array => CmsPage::query()
                            ->orderBy('id')
                            ->get()
                            ->mapWithKeys(fn (CmsPage $page): array => [
                                $page->id => $page->title.' ('.($page->is_homepage ? '/' : '/'.$page->slug).')',
                            ])
                            ->all())
                        ->required()
                        ->searchable()
                        ->reactive()
                        ->disabledOn('edit'),
                    TextInput::make('sort_order')
                        ->label('Display Order')
                        ->numeric()
                        ->minValue(0)
                        ->default(function (Get $get): int {
                            $pageId = (int) ($get('page_id') ?? 0);
                            if ($pageId <= 0) {
                                return 0;
                            }
                            $page = CmsPage::query()->with(['publishedVersion', 'draftVersion'])->find($pageId);
                            $version = $page?->publishedVersion ?? $page?->draftVersion;

                            return $version ? (((int) $version->sections()->max('sort_order')) + 1) : 0;
                        })
                        ->required()
                        ->helperText('Lower numbers appear higher on the page.'),
                    Toggle::make('apply_live')
                        ->label('Publish Live Immediately')
                        ->default(true)
                        ->inline(false)
                        ->visible(fn (): bool => auth()->user()?->can('cms.publish') ?? false),
                ]),

            ...CmsSectionSchema::fields(includeLayoutHeader: true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('version.page.title')
                    ->label('Page')
                    ->description(fn (CmsPageSection $record): string => $record->version?->page?->is_homepage
                        ? '/ (Homepage)'
                        : '/'.($record->version?->page?->slug ?? ''))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('component_type')
                    ->label('Section Type')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (string $state): string => ComponentRegistry::COMPONENT_TYPES[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('heading_preview')
                    ->label('Heading / Label')
                    ->state(function (CmsPageSection $record): string {
                        $config = is_array($record->config) ? $record->config : [];

                        return trim((string) ($config['heading'] ?? $config['text'] ?? $config['eyebrow'] ?? '—')) ?: '—';
                    })
                    ->limit(42)
                    ->wrap(),
                TextColumn::make('assets_summary')
                    ->label('Media & Icons')
                    ->badge()
                    ->color('gray')
                    ->state(fn (CmsPageSection $record): string => self::summarizeAssets($record)),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('style_preset')
                    ->label('Style')
                    ->badge()
                    ->color('warning'),
                IconColumn::make('is_visible')
                    ->label('Visible')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('page_id')
                    ->label('Page')
                    ->options(fn (): array => CmsPage::query()->orderBy('id')->pluck('title', 'id')->all())
                    ->query(function (Builder $query, array $data): Builder {
                        $pageId = $data['value'] ?? null;
                        if (blank($pageId)) {
                            return $query;
                        }

                        return $query->whereHas('version', fn (Builder $vq) => $vq->where('page_id', (int) $pageId));
                    }),
                SelectFilter::make('component_type')
                    ->label('Section Type')
                    ->options(ComponentRegistry::options()),
                TernaryFilter::make('is_visible')
                    ->label('Visible'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->after(function (CmsPageSection $record): void {
                        $page = $record->version?->page;
                        if ($page !== null) {
                            app(PageRendererService::class)->invalidatePage($page);
                        }
                    }),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCmsPageSections::route('/'),
            'create' => Pages\CreateCmsPageSection::route('/create'),
            'edit' => Pages\EditCmsPageSection::route('/{record}/edit'),
        ];
    }

    private static function summarizeAssets(CmsPageSection $record): string
    {
        $config = is_array($record->config) ? $record->config : [];
        $parts = [];

        if (filled($config['icon'] ?? null) || filled($config['icon_image_url'] ?? null)) {
            $parts[] = 'Icon';
        }

        $mediaCount = 0;
        foreach (['image_url', 'mobile_image_url', 'video_url'] as $key) {
            if (filled($config[$key] ?? null)) {
                $mediaCount++;
            }
        }
        foreach (['slides', 'cards', 'images', 'stories', 'styles', 'items'] as $listKey) {
            if (is_array($config[$listKey] ?? null)) {
                foreach ($config[$listKey] as $entry) {
                    if (is_array($entry) && (filled($entry['image_url'] ?? null) || filled($entry['image'] ?? null) || filled($entry['url'] ?? null) || filled($entry['video_url'] ?? null) || filled($entry['avatar_url'] ?? null) || filled($entry['icon'] ?? null) || filled($entry['icon_image_url'] ?? null))) {
                        $mediaCount++;
                    }
                }
            }
        }

        if ($mediaCount > 0) {
            $parts[] = "{$mediaCount} Media/Items";
        }

        return $parts === [] ? 'Text only' : implode(' + ', $parts);
    }
}
