<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Forms\Components\JoditEditor;
use App\Filament\Forms\Support\ResponsiveImageFields;
use App\Filament\Resources\BlogPostResource\Pages;
use App\Modules\Blog\Models\BlogPost;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use UnitEnum;

class BlogPostResource extends Resource
{
    protected static ?string $model = BlogPost::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|UnitEnum|null $navigationGroup = 'Website & SEO';

    protected static ?string $navigationLabel = 'Blog Posts';

    protected static ?string $modelLabel = 'Blog Post';

    protected static ?string $pluralModelLabel = 'Blog Posts';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'slug', 'category', 'excerpt', 'author_name'];
    }

    /**
     * @return array<string, string>
     */
    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var BlogPost $record */
        return [
            'Category' => $record->categoryLabel(),
            'Status' => ucfirst((string) $record->status),
            'URL' => '/blogs/'.$record->slug,
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Blog Post Editor')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('1. Article Content')
                        ->icon('heroicon-o-document-text')
                        ->schema([
                            Section::make('Post Details')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('title')
                                        ->required()
                                        ->maxLength(200)
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (?string $state, Set $set, ?BlogPost $record): void {
                                            if ($record === null && filled($state)) {
                                                $set('slug', Str::slug($state));
                                            }
                                        }),
                                    TextInput::make('slug')
                                        ->required()
                                        ->maxLength(200)
                                        ->unique(ignoreRecord: true)
                                        ->helperText('Public URL: /blogs/{slug}'),
                                    Select::make('category')
                                        ->options(BlogPost::CATEGORIES)
                                        ->default('travel_guide')
                                        ->required()
                                        ->searchable(),
                                    TagsInput::make('tags')
                                        ->placeholder('Hunza, Autumn, Road Trip...')
                                        ->helperText('Press Enter after each tag.'),
                                    TextInput::make('author_name')
                                        ->label('Author Display Name')
                                        ->maxLength(120)
                                        ->placeholder('Precious Pakistan Editorial'),
                                    TextInput::make('read_time_minutes')
                                        ->label('Estimated Read Time (Minutes)')
                                        ->numeric()
                                        ->minValue(1)
                                        ->maxValue(60)
                                        ->default(4)
                                        ->required(),
                                    Textarea::make('excerpt')
                                        ->rows(3)
                                        ->maxLength(500)
                                        ->helperText('Short summary shown on the Homepage Blogs slider and /blogs listing cards.')
                                        ->columnSpanFull(),
                                    JoditEditor::make('body_html')
                                        ->label('Article Body')
                                        ->required()
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('2. Media Gallery & Videos')
                        ->icon('heroicon-o-photo')
                        ->schema([
                            ResponsiveImageFields::section(
                                directory: 'blogs',
                                desktopField: 'hero_image_url',
                                mobileField: 'hero_image_mobile_url',
                                includeGallery: true,
                                title: 'Featured Cover Image & Photo Gallery (Multiple Images)',
                            ),

                            Section::make('Blog Videos (Uploaded Files & External Video Links)')
                                ->description('Add multiple videos to this article by uploading MP4/WebM/MOV files or pasting YouTube, Vimeo, or direct MP4 links.')
                                ->schema([
                                    Repeater::make('videos')
                                        ->label('Videos')
                                        ->collapsible()
                                        ->reorderable()
                                        ->addActionLabel('+ Add Video')
                                        ->itemLabel(fn (array $state): string => trim((string) ($state['title'] ?? '')) ?: (($state['source_type'] ?? 'external') === 'upload' ? 'Uploaded Video' : 'External Video Link'))
                                        ->schema([
                                            Select::make('source_type')
                                                ->label('Video Source')
                                                ->options([
                                                    'external' => 'External Link (YouTube, Vimeo, or Direct MP4/WebM URL)',
                                                    'upload' => 'Upload Video File (MP4 / WebM / MOV)',
                                                ])
                                                ->default('external')
                                                ->required()
                                                ->reactive(),
                                            TextInput::make('title')
                                                ->label('Video Title (Optional)')
                                                ->maxLength(160)
                                                ->placeholder('e.g. Driving Across Passu Cones'),
                                            TextInput::make('external_url')
                                                ->label('External Video URL')
                                                ->url()
                                                ->maxLength(500)
                                                ->placeholder('https://www.youtube.com/watch?v=... or https://vimeo.com/...')
                                                ->visible(fn (Get $get): bool => ($get('source_type') ?? 'external') === 'external')
                                                ->required(fn (Get $get): bool => ($get('source_type') ?? 'external') === 'external')
                                                ->columnSpanFull(),
                                            FileUpload::make('video_file')
                                                ->label('Upload Video File (MP4 / WebM / MOV)')
                                                ->disk('uploads')
                                                ->directory('blogs/videos')
                                                ->visibility('public')
                                                ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime', 'video/ogg'])
                                                ->maxSize((int) config('precious.uploads.max_video_kb', 51200))
                                                ->openable()
                                                ->downloadable()
                                                ->visible(fn (Get $get): bool => ($get('source_type') ?? 'external') === 'upload')
                                                ->required(fn (Get $get): bool => ($get('source_type') ?? 'external') === 'upload')
                                                ->columnSpanFull(),
                                            Textarea::make('caption')
                                                ->label('Caption (Optional)')
                                                ->rows(2)
                                                ->maxLength(300)
                                                ->columnSpanFull(),
                                        ])
                                        ->columns(2)
                                        ->columnSpanFull(),
                                ]),
                        ]),

                    Tab::make('3. Publishing & SEO')
                        ->icon('heroicon-o-globe-alt')
                        ->schema([
                            Section::make('Visibility & Scheduling')
                                ->columns(3)
                                ->schema([
                                    Select::make('status')
                                        ->options([
                                            BlogPost::STATUS_DRAFT => 'Draft (Hidden)',
                                            BlogPost::STATUS_PUBLISHED => 'Published (Live)',
                                        ])
                                        ->default(BlogPost::STATUS_DRAFT)
                                        ->required(),
                                    DateTimePicker::make('published_at')
                                        ->label('Publish Date & Time')
                                        ->seconds(false)
                                        ->helperText('Leave blank to publish immediately when status is Published.'),
                                    Toggle::make('is_featured')
                                        ->label('Feature in Homepage Slider')
                                        ->helperText('Featured posts appear first in the Homepage Blogs slider.')
                                        ->inline(false)
                                        ->default(false),
                                ]),
                            Section::make('Search Engine Optimization (SEO)')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('seo_title')
                                        ->label('SEO Title')
                                        ->maxLength(190),
                                    TextInput::make('seo_description')
                                        ->label('SEO Meta Description')
                                        ->maxLength(320),
                                    ResponsiveImageFields::allowAllImages(FileUpload::make('og_image_url'))
                                        ->label('Social Share Image (OG Image, Optional)')
                                        ->disk('uploads')
                                        ->directory('blogs/og')
                                        ->visibility('public')
                                        ->imageEditor()
                                        ->openable(),
                                    Toggle::make('noindex')
                                        ->label('Hide from Search Engines (noindex)')
                                        ->inline(false)
                                        ->default(false),
                                ]),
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
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (BlogPost $record): string => '/blogs/'.$record->slug),
                TextColumn::make('category')
                    ->badge()
                    ->color('primary')
                    ->formatStateUsing(fn (string $state): string => BlogPost::CATEGORIES[$state] ?? Str::headline($state)),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === BlogPost::STATUS_PUBLISHED ? 'success' : 'gray')
                    ->sortable(),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('author_name')
                    ->label('Author')
                    ->placeholder('Editorial')
                    ->toggleable(),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->dateTime('M j, Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')->options(BlogPost::CATEGORIES),
                SelectFilter::make('status')->options([
                    BlogPost::STATUS_DRAFT => 'Draft',
                    BlogPost::STATUS_PUBLISHED => 'Published',
                ]),
                TernaryFilter::make('is_featured')->label('Featured'),
            ])
            ->recordActions([
                Action::make('view_live')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (BlogPost $record): string => $record->publicUrl())
                    ->openUrlInNewTab()
                    ->visible(fn (BlogPost $record): bool => $record->status === BlogPost::STATUS_PUBLISHED),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBlogPosts::route('/'),
            'create' => Pages\CreateBlogPost::route('/create'),
            'edit' => Pages\EditBlogPost::route('/{record}/edit'),
        ];
    }
}
