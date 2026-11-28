<?php

namespace App\Filament\Resources;

use App\Filament\Forms\Support\ResponsiveImageFields;
use App\Filament\Resources\CmsPageResource\Pages;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Support\ComponentRegistry;
use App\Modules\Cms\Support\ThemePresets;
use App\Shared\Support\DisplayTimezone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CmsPageResource extends Resource
{
    protected static ?string $model = CmsPage::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'CMS & Content';

    protected static ?string $navigationLabel = 'Pages & Visual Builder';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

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
                                    $hiddenPart = ($state['is_visible'] ?? true) ? '' : ' [Hidden]';

                                    return $typeLabel.$titlePart.$hiddenPart;
                                })
                                ->schema([
                                    Section::make('Section Layout & Visibility')
                                        ->compact()
                                        ->columns(4)
                                        ->columnSpanFull()
                                        ->schema([
                                            Select::make('component_type')
                                                ->label('Section Type')
                                                ->options(ComponentRegistry::options())
                                                ->required()
                                                ->reactive()
                                                ->helperText('Choose what kind of block this is.'),
                                            Select::make('style_preset')
                                                ->label('Background Style')
                                                ->options(ThemePresets::sectionStylePresets())
                                                ->default('default')
                                                ->required(),
                                            Select::make('device_visibility')
                                                ->label('Show On')
                                                ->options(ThemePresets::deviceVisibilityOptions())
                                                ->default('all')
                                                ->required(),
                                            Toggle::make('is_visible')
                                                ->label('Visible on Page')
                                                ->default(true)
                                                ->inline(false),
                                        ]),

                                    // Common header fields scoped to sections that actually use them
                                    TextInput::make('config.eyebrow')
                                        ->label('Small Kicker / Eyebrow')
                                        ->maxLength(80)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['content_block', 'cards_grid', 'image_gallery', 'testimonials', 'accordion_faq', 'contact_form', 'map_embed', 'tours_carousel', 'destination_grid', 'vehicles_carousel', 'seo_block'], true)),

                                    TextInput::make('config.badge')
                                        ->label('Badge Pill Text')
                                        ->maxLength(120)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner', 'digital_nomad_section'], true)),

                                    TextInput::make('config.heading')
                                        ->label('Section Heading')
                                        ->maxLength(220)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'content_block', 'cards_grid', 'image_gallery', 'cta_banner', 'testimonials', 'accordion_faq', 'contact_form', 'map_embed', 'tours_carousel', 'destination_grid', 'vehicles_carousel', 'digital_nomad_section', 'seo_block'], true)),

                                    Select::make('config.alignment')
                                        ->label('Text Alignment')
                                        ->options(['left' => 'Left Aligned', 'center' => 'Centered'])
                                        ->default('left')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'content_block'),

                                    Select::make('config.columns')
                                        ->label('Cards Per Row')
                                        ->options([2 => '2 Columns', 3 => '3 Columns', 4 => '4 Columns'])
                                        ->default(3)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'cards_grid'),

                                    Textarea::make('config.subheading')
                                        ->label('Hero Subheading / Intro')
                                        ->rows(2)
                                        ->maxLength(600)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'hero_banner')
                                        ->columnSpanFull(),

                                    Toggle::make('config.show_search_bar')
                                        ->label('Show Multi-Service Search Bar (Tours + Cars Rental)')
                                        ->default(false)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'hero_banner'),

                                    Textarea::make('config.subtitle')
                                        ->label('Section Subtitle')
                                        ->rows(2)
                                        ->maxLength(400)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['cards_grid', 'image_gallery', 'accordion_faq', 'contact_form', 'map_embed', 'tours_carousel', 'destination_grid', 'vehicles_carousel'], true))
                                        ->columnSpanFull(),

                                    Textarea::make('config.body')
                                        ->label('Description Text')
                                        ->rows(3)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['cta_banner', 'digital_nomad_section'], true))
                                        ->columnSpanFull(),

                                    Textarea::make('config.driver_note')
                                        ->label('Driver Included Notice')
                                        ->rows(2)
                                        ->maxLength(250)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'vehicles_carousel')
                                        ->columnSpanFull(),

                                    Textarea::make('config.connectivity_disclaimer')
                                        ->label('Connectivity & Power Honesty Notice')
                                        ->rows(2)
                                        ->maxLength(350)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'digital_nomad_section')
                                        ->columnSpanFull(),

                                    TagsInput::make('config.highlights')
                                        ->label('Key Highlights (press Enter after each item)')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'digital_nomad_section')
                                        ->columnSpanFull(),

                                    Textarea::make('config.body_html')
                                        ->label('Rich Content (Safe HTML)')
                                        ->rows(5)
                                        ->helperText('Supports <p>, <h3>, <ul>, <li>, <strong>, <a>. Unsafe scripts are stripped automatically.')
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['content_block', 'seo_block'], true))
                                        ->columnSpanFull(),

                                    // Announcement Strip
                                    TextInput::make('config.text')
                                        ->label('Announcement Message')
                                        ->maxLength(250)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'announcement_strip')
                                        ->columnSpanFull(),
                                    TextInput::make('config.link_label')
                                        ->label('Announcement Link Text')
                                        ->maxLength(60)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'announcement_strip'),
                                    TextInput::make('config.link_href')
                                        ->label('Announcement Link URL')
                                        ->maxLength(255)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'announcement_strip'),

                                    // Digital Nomad CTA + Images
                                    TextInput::make('config.cta_label')
                                        ->label('Button Label')
                                        ->maxLength(80)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'digital_nomad_section'),
                                    TextInput::make('config.cta_href')
                                        ->label('Button URL')
                                        ->maxLength(255)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'digital_nomad_section'),
                                    ResponsiveImageFields::allowAllImages(FileUpload::make('config.image_url'))
                                        ->label('Digital Nomad Section Image (Desktop 16:9)')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'digital_nomad_section')
                                        ->disk('uploads')
                                        ->directory('nomads/cms')
                                        ->visibility('public')
                                        ->imageEditor()
                                        ->imageEditorAspectRatios(['16:9', '16:10', null]),
                                    ResponsiveImageFields::allowAllImages(FileUpload::make('config.mobile_image_url'))
                                        ->label('Digital Nomad Section Image (Mobile 4:5)')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'digital_nomad_section')
                                        ->disk('uploads')
                                        ->directory('nomads/cms')
                                        ->visibility('public')
                                        ->imageEditor()
                                        ->imageEditorAspectRatios(['4:5', '3:4', null]),

                                    // Primary & Secondary CTAs (Hero & CTA Banner)
                                    TextInput::make('config.primary_cta_label')
                                        ->label('Primary Button Label')
                                        ->maxLength(80)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner'], true)),
                                    TextInput::make('config.primary_cta_href')
                                        ->label('Primary Button URL')
                                        ->maxLength(255)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner'], true)),
                                    TextInput::make('config.secondary_cta_label')
                                        ->label('Secondary Button Label')
                                        ->maxLength(80)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner'], true)),
                                    TextInput::make('config.secondary_cta_href')
                                        ->label('Secondary Button URL')
                                        ->maxLength(255)
                                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner'], true)),

                                    // Hero Slideshow (Images or Trimmed Web-Optimized Videos)
                                    Repeater::make('config.slides')
                                        ->label('Hero Slideshow Media (Images or Trimmed Web-Optimized Videos)')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'hero_banner')
                                        ->collapsible()
                                        ->addActionLabel('+ Add Hero Slide')
                                        ->itemLabel(fn (array $state): string => (($state['media_type'] ?? 'image') === 'video' ? 'Video: ' : 'Image: ').($state['location_badge'] ?? 'Slide'))
                                        ->schema([
                                            Select::make('media_type')
                                                ->label('Slide Media Type')
                                                ->options([
                                                    'image' => 'Image Slide (Desktop 16:9 & Mobile 4:5)',
                                                    'video' => 'Video Slide (MP4 / WebM with Trim & Audio Control)',
                                                ])
                                                ->default('image')
                                                ->reactive()
                                                ->required()
                                                ->columnSpanFull(),
                                            FileUpload::make('video_url')
                                                ->label('Hero Video File (MP4 / WebM / MOV, max 50 MB)')
                                                ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video')
                                                ->disk('uploads')
                                                ->directory('hero/videos')
                                                ->visibility('public')
                                                ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                                                ->maxSize(51200)
                                                ->live()
                                                ->columnSpanFull(),
                                            ViewField::make('video_trimmer_preview')
                                                ->view('filament.forms.hero-video-trimmer')
                                                ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video')
                                                ->columnSpanFull(),
                                            TextInput::make('trim_start')
                                                ->label('Trim Start (seconds)')
                                                ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video')
                                                ->numeric()
                                                ->minValue(0)
                                                ->step('0.1')
                                                ->default(0),
                                            TextInput::make('trim_end')
                                                ->label('Trim End (seconds, blank = full)')
                                                ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video')
                                                ->numeric()
                                                ->minValue(0.5)
                                                ->step('0.1')
                                                ->nullable(),
                                            Toggle::make('mute_audio')
                                                ->label('No Music / Mute Audio (Recommended for fast autoplay)')
                                                ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video')
                                                ->default(true)
                                                ->reactive(),
                                            TextInput::make('volume')
                                                ->label('Audio Volume (%)')
                                                ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video' && ! (bool) ($get('mute_audio') ?? true))
                                                ->numeric()
                                                ->minValue(0)
                                                ->maxValue(100)
                                                ->default(70),
                                            Select::make('video_quality')
                                                ->label('Web Optimization Preset')
                                                ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video')
                                                ->options([
                                                    'fast_720p' => 'Fast Web (720p H.264 +faststart, smallest file)',
                                                    'balanced_1080p' => 'Balanced HD (1080p H.264 +faststart)',
                                                    'original' => 'Keep Original Video',
                                                ])
                                                ->default('fast_720p'),
                                            ResponsiveImageFields::allowAllImages(FileUpload::make('image_url'))
                                                ->label(fn (Get $get): string => ($get('media_type') ?? 'image') === 'video' ? 'Video Poster / Fallback Image (Recommended)' : 'Desktop Slide Image (16:9)')
                                                ->disk('uploads')
                                                ->directory('hero/desktop')
                                                ->visibility('public')
                                                ->imageEditor()
                                                ->imageEditorAspectRatios(['16:9', '21:9', null]),
                                            ResponsiveImageFields::allowAllImages(FileUpload::make('mobile_image_url'))
                                                ->label('Mobile Slide Image (4:5 Portrait)')
                                                ->disk('uploads')
                                                ->directory('hero/mobile')
                                                ->visibility('public')
                                                ->imageEditor()
                                                ->imageEditorAspectRatios(['4:5', '3:4', '9:16', null]),
                                            TextInput::make('location_badge')->label('Location Badge')->maxLength(100),
                                            TextInput::make('caption')->label('Short Caption')->maxLength(180),
                                        ])
                                        ->columns(2)
                                        ->columnSpanFull(),

                                    // Friendly Visual Repeaters for Cards, FAQs & Gallery
                                    Repeater::make('config.cards')
                                        ->label('Cards')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'cards_grid')
                                        ->collapsible()
                                        ->addActionLabel('+ Add Card')
                                        ->schema([
                                            TextInput::make('title')->required()->maxLength(140),
                                            TextInput::make('link_label')->label('Link Label')->maxLength(60),
                                            TextInput::make('link_href')->label('Link URL')->maxLength(255),
                                            Textarea::make('body')->label('Card Text')->rows(2)->maxLength(500)->columnSpanFull(),
                                        ])
                                        ->columns(3)
                                        ->columnSpanFull(),

                                    Repeater::make('config.items')
                                        ->label('FAQ Questions & Answers')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'accordion_faq')
                                        ->collapsible()
                                        ->addActionLabel('+ Add FAQ')
                                        ->schema([
                                            TextInput::make('question')->required()->maxLength(240),
                                            Textarea::make('answer_html')->label('Answer')->rows(3)->required(),
                                        ])
                                        ->columnSpanFull(),

                                    Repeater::make('config.images')
                                        ->label('Gallery Images')
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'image_gallery')
                                        ->collapsible()
                                        ->addActionLabel('+ Add Image')
                                        ->schema([
                                            ResponsiveImageFields::allowAllImages(FileUpload::make('url'))
                                                ->label('Image')
                                                ->disk('uploads')
                                                ->directory('cms/gallery')
                                                ->visibility('public')
                                                ->required(),
                                            TextInput::make('caption')->maxLength(200),
                                        ])
                                        ->columns(2)
                                        ->columnSpanFull(),

                                    // Contact Form options
                                    Toggle::make('config.show_phone_field')
                                        ->label('Show Phone Field')
                                        ->default(true)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'contact_form'),
                                    Toggle::make('config.show_trip_dates_field')
                                        ->label('Show Trip Dates Field')
                                        ->default(true)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'contact_form'),
                                    TextInput::make('config.consent_text')
                                        ->label('Privacy Consent Text')
                                        ->maxLength(300)
                                        ->visible(fn (Get $get): bool => $get('component_type') === 'contact_form')
                                        ->columnSpanFull(),

                                    // Advanced JSON tucked away behind an explicit developer toggle
                                    Toggle::make('show_advanced_json')
                                        ->label('Advanced: Edit Raw Section JSON')
                                        ->default(false)
                                        ->reactive()
                                        ->columnSpanFull(),
                                    Textarea::make('config_json')
                                        ->label('Raw Section Config (JSON)')
                                        ->rows(6)
                                        ->visible(fn (Get $get): bool => (bool) $get('show_advanced_json'))
                                        ->helperText('Optional developer override. Validated strictly against ComponentRegistry on save.')
                                        ->columnSpanFull(),
                                ])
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
                                ->helperText('Example: about, contact, faqs (no leading slash).'),
                            Toggle::make('is_homepage')
                                ->label('Set as Site Homepage (/)'),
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
                    ->formatStateUsing(fn (string $state, CmsPage $record): string => $record->is_homepage ? '/ ('.$state.')' : '/'.$state),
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
                    ->visible(fn (CmsPage $record): bool => ! $record->is_homepage),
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
