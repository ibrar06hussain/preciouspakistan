<?php

declare(strict_types=1);

namespace App\Filament\Forms\Support;

use App\Modules\Cms\Support\ComponentRegistry;
use App\Modules\Cms\Support\SectionIconRegistry;
use App\Modules\Cms\Support\ThemePresets;
use App\Modules\Tours\Models\Tour;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

final class CmsSectionSchema
{
    /**
     * Component types that share a section heading block and optional section-level icon.
     *
     * @var list<string>
     */
    private const ICON_SECTION_TYPES = [
        'content_block',
        'cards_grid',
        'image_gallery',
        'cta_banner',
        'testimonials',
        'accordion_faq',
        'tours_carousel',
        'featured_tours_grid',
        'popular_treks_grid',
        'stories_guides',
        'awards_strip',
        'travel_styles_grid',
        'offers_newsletter',
        'destination_grid',
        'vehicles_carousel',
        'blogs_slider',
        'traveller_feedback',
        'social_icons',
        'seo_block',
        'live_catalog',
    ];

    /**
     * Reusable schema fields for any CMS section (inside Page Builder Repeater or standalone PageSection resource).
     *
     * @return list<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field>
     */
    public static function fields(bool $includeLayoutHeader = true): array
    {
        $fields = [];

        if ($includeLayoutHeader) {
            $fields[] = Section::make('Section Layout & Visibility')
                ->compact()
                ->columns(4)
                ->columnSpanFull()
                ->schema([
                    Select::make('component_type')
                        ->label('Section Type')
                        ->options(ComponentRegistry::options())
                        ->required()
                        ->searchable()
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
                ]);
        }

        return array_merge($fields, [
            // Section Heading & Header Fields
            TextInput::make('config.eyebrow')
                ->label('Small Kicker / Eyebrow')
                ->maxLength(80)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), [
                    'content_block',
                    'cards_grid',
                    'image_gallery',
                    'testimonials',
                    'accordion_faq',
                    'contact_form',
                    'map_embed',
                    'tours_carousel',
                    'featured_tours_grid',
                    'popular_treks_grid',
                    'stories_guides',
                    'awards_strip',
                    'travel_styles_grid',
                    'offers_newsletter',
                    'destination_grid',
                    'vehicles_carousel',
                    'blogs_slider',
                    'traveller_feedback',
                    'seo_block',
                    'live_catalog',
                ], true)),

            TextInput::make('config.badge')
                ->label('Badge Pill Text')
                ->maxLength(120)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner', 'digital_nomad_section', 'offers_newsletter'], true)),

            TextInput::make('config.heading')
                ->label('Section Heading')
                ->maxLength(220)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), [
                    'hero_banner',
                    'content_block',
                    'cards_grid',
                    'image_gallery',
                    'cta_banner',
                    'testimonials',
                    'accordion_faq',
                    'contact_form',
                    'map_embed',
                    'tours_carousel',
                    'featured_tours_grid',
                    'popular_treks_grid',
                    'stories_guides',
                    'awards_strip',
                    'travel_styles_grid',
                    'offers_newsletter',
                    'destination_grid',
                    'vehicles_carousel',
                    'blogs_slider',
                    'traveller_feedback',
                    'digital_nomad_section',
                    'social_icons',
                    'seo_block',
                    'live_catalog',
                ], true)),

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

            TextInput::make('config.limit')
                ->label('Max Items to Display')
                ->numeric()
                ->minValue(4)
                ->maxValue(12)
                ->default(10)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), ['featured_tours_grid', 'popular_treks_grid', 'blogs_slider', 'traveller_feedback'], true)),

            Textarea::make('config.subheading')
                ->label('Hero Subheading / Intro')
                ->rows(2)
                ->maxLength(600)
                ->visible(fn (Get $get): bool => $get('component_type') === 'hero_banner')
                ->columnSpanFull(),

            Toggle::make('config.show_search_bar')
                ->label('Show Multi-Service Search Bar (Tours + Treks + Car Rentals)')
                ->default(false)
                ->visible(fn (Get $get): bool => $get('component_type') === 'hero_banner'),

            Textarea::make('config.subtitle')
                ->label('Section Subtitle')
                ->rows(2)
                ->maxLength(400)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), [
                    'cards_grid',
                    'image_gallery',
                    'accordion_faq',
                    'contact_form',
                    'map_embed',
                    'tours_carousel',
                    'featured_tours_grid',
                    'popular_treks_grid',
                    'stories_guides',
                    'awards_strip',
                    'travel_styles_grid',
                    'offers_newsletter',
                    'destination_grid',
                    'vehicles_carousel',
                    'blogs_slider',
                    'traveller_feedback',
                    'social_icons',
                    'live_catalog',
                ], true))
                ->columnSpanFull(),

            // Live Page Listing / Catalog Controls
            Select::make('config.catalog_source')
                ->label('Live Catalog Data Source')
                ->options([
                    'auto' => 'Auto (Match Current Page Catalog)',
                    'tours' => 'Tours Catalog',
                    'treks' => 'Treks Catalog',
                    'destinations' => 'Destinations Explorer',
                    'fleet' => 'Company Fleet & Car Rentals',
                    'nomads' => 'Digital Nomad Workspaces',
                    'blogs' => 'Travel Blogs',
                ])
                ->default('auto')
                ->reactive()
                ->visible(fn (Get $get): bool => $get('component_type') === 'live_catalog')
                ->helperText('Choose Auto on system pages (/tours, /skardu, /fleet) or pick any catalog to embed it on custom pages.'),
            Select::make('config.category_filter')
                ->label('Optional Tour Category Filter')
                ->options(Tour::TOUR_ONLY_CATEGORIES)
                ->placeholder('All Tour Categories')
                ->visible(fn (Get $get): bool => $get('component_type') === 'live_catalog' && ($get('config.catalog_source') ?? 'auto') === 'tours'),
            TextInput::make('config.destination_slug')
                ->label('Optional Destination Slug Filter')
                ->placeholder('e.g. hunza, skardu')
                ->maxLength(120)
                ->visible(fn (Get $get): bool => $get('component_type') === 'live_catalog' && ($get('config.catalog_source') ?? 'auto') === 'tours'),

            // Optional Section Icon & Media Controls
            Section::make('Section Icon & Media (Optional)')
                ->compact()
                ->collapsible()
                ->columns(2)
                ->columnSpanFull()
                ->visible(fn (Get $get): bool => in_array($get('component_type'), self::ICON_SECTION_TYPES, true))
                ->schema([
                    Select::make('config.icon')
                        ->label('Section Icon (Travel & Hospitality Library)')
                        ->options(SectionIconRegistry::options())
                        ->searchable()
                        ->placeholder('None (no icon)'),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('config.icon_image_url'))
                        ->label('Or Upload Custom Icon Image (PNG / SVG / WebP)')
                        ->disk('uploads')
                        ->directory('cms/icons')
                        ->visibility('public')
                        ->imageEditor()
                        ->openable()
                        ->helperText('Optional custom icon file. Overrides the library icon above if uploaded.'),

                    Select::make('config.media_type')
                        ->label('Section Media Type')
                        ->options([
                            'none' => 'No Media (Text Only)',
                            'image' => 'Featured Image',
                            'video' => 'Featured Video (MP4 / WebM)',
                        ])
                        ->default('none')
                        ->reactive()
                        ->visible(fn (Get $get): bool => $get('component_type') === 'content_block'),

                    Select::make('config.media_position')
                        ->label('Media Placement')
                        ->options([
                            'right' => 'Right Side of Text',
                            'left' => 'Left Side of Text',
                            'top' => 'Banner Above Text',
                            'background' => 'Full Background Behind Text',
                        ])
                        ->default('right')
                        ->visible(fn (Get $get): bool => $get('component_type') === 'content_block' && in_array($get('config.media_type') ?? 'none', ['image', 'video'], true)),

                    ResponsiveImageFields::allowAllImages(FileUpload::make('config.image_url'))
                        ->label(fn (Get $get): string => $get('component_type') === 'content_block' && ($get('config.media_type') ?? 'none') === 'video'
                            ? 'Video Poster / Fallback Image'
                            : 'Section Feature / Background Image')
                        ->disk('uploads')
                        ->directory('cms/media')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['16:9', '4:3', '1:1', null])
                        ->openable()
                        ->visible(fn (Get $get): bool => in_array($get('component_type'), ['cta_banner', 'offers_newsletter', 'seo_block'], true)
                            || ($get('component_type') === 'content_block' && in_array($get('config.media_type') ?? 'none', ['image', 'video'], true))),

                    FileUpload::make('config.video_url')
                        ->label('Section Video File (MP4 / WebM / MOV, max 50 MB)')
                        ->disk('uploads')
                        ->directory('cms/videos')
                        ->visibility('public')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                        ->maxSize(51200)
                        ->visible(fn (Get $get): bool => $get('component_type') === 'content_block' && ($get('config.media_type') ?? 'none') === 'video'),

                    TextInput::make('config.image_caption')
                        ->label('Image Caption Overlay')
                        ->maxLength(180)
                        ->visible(fn (Get $get): bool => $get('component_type') === 'offers_newsletter')
                        ->columnSpanFull(),
                ]),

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

            // Single Button Label / URL (Digital Nomad, Offers Newsletter, Featured Grids)
            TextInput::make('config.cta_label')
                ->label('Button Label')
                ->maxLength(80)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), ['digital_nomad_section', 'offers_newsletter', 'featured_tours_grid', 'popular_treks_grid', 'content_block'], true)),
            TextInput::make('config.cta_href')
                ->label('Button URL')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), ['digital_nomad_section', 'featured_tours_grid', 'popular_treks_grid', 'content_block'], true)),

            // Digital Nomad Images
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

            // Primary & Secondary CTAs (Hero, CTA Banner, Content Block)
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
                ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner', 'content_block'], true)),
            TextInput::make('config.secondary_cta_href')
                ->label('Secondary Button URL')
                ->maxLength(255)
                ->visible(fn (Get $get): bool => in_array($get('component_type'), ['hero_banner', 'cta_banner', 'content_block'], true)),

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

            // Cards Grid Repeater (with Icons, Custom Icon Images & Card Photos)
            Repeater::make('config.cards')
                ->label('Cards (Text, Icons & Images)')
                ->visible(fn (Get $get): bool => $get('component_type') === 'cards_grid')
                ->collapsible()
                ->addActionLabel('+ Add Card')
                ->itemLabel(fn (array $state): string => trim((string) ($state['title'] ?? '')) ?: 'Card Item')
                ->schema([
                    TextInput::make('title')->required()->maxLength(140),
                    TextInput::make('badge')->label('Badge Pill')->maxLength(60),
                    Select::make('icon')
                        ->label('Card Icon')
                        ->options(SectionIconRegistry::options())
                        ->searchable()
                        ->placeholder('None'),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('icon_image_url'))
                        ->label('Custom Icon Image')
                        ->disk('uploads')
                        ->directory('cms/icons')
                        ->visibility('public')
                        ->imageEditor()
                        ->openable(),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('image_url'))
                        ->label('Card Header Image (Optional)')
                        ->disk('uploads')
                        ->directory('cms/cards')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['16:10', '16:9', '4:3', null])
                        ->openable()
                        ->columnSpanFull(),
                    Textarea::make('body')->label('Card Text')->rows(2)->maxLength(400)->columnSpanFull(),
                    TextInput::make('cta_label')->label('Button Label')->maxLength(60),
                    TextInput::make('cta_href')->label('Button URL')->maxLength(255),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Awards & Trust Strip Repeater
            Repeater::make('config.items')
                ->label('Awards & Trust Badges')
                ->visible(fn (Get $get): bool => $get('component_type') === 'awards_strip')
                ->collapsible()
                ->addActionLabel('+ Add Award / Badge')
                ->itemLabel(fn (array $state): string => trim((string) ($state['title'] ?? '')) ?: 'Trust Badge')
                ->schema([
                    TextInput::make('title')->required()->maxLength(120),
                    TextInput::make('subtitle')->maxLength(180),
                    Select::make('icon')
                        ->label('Badge Icon')
                        ->options(SectionIconRegistry::options())
                        ->default('badge-check')
                        ->searchable(),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('icon_image_url'))
                        ->label('Custom Badge Image / Seal')
                        ->disk('uploads')
                        ->directory('cms/icons')
                        ->visibility('public')
                        ->imageEditor()
                        ->openable(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Stories & Travel Guides Repeater
            Repeater::make('config.stories')
                ->label('Stories & Travel Guides')
                ->visible(fn (Get $get): bool => $get('component_type') === 'stories_guides')
                ->collapsible()
                ->addActionLabel('+ Add Story / Guide')
                ->itemLabel(fn (array $state): string => trim((string) ($state['title'] ?? '')) ?: 'Story')
                ->schema([
                    TextInput::make('category')->label('Category Tag')->maxLength(60),
                    TextInput::make('title')->required()->maxLength(180),
                    Select::make('icon')
                        ->label('Story Icon (Optional)')
                        ->options(SectionIconRegistry::options())
                        ->searchable()
                        ->placeholder('None'),
                    TextInput::make('href')->label('Link URL')->default('/tours')->maxLength(255),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('image'))
                        ->label('Cover Image')
                        ->disk('uploads')
                        ->directory('cms/stories')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['16:10', '16:9', null])
                        ->openable()
                        ->columnSpanFull(),
                    Textarea::make('excerpt')->rows(2)->maxLength(320)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Travel Styles Grid Repeater
            Repeater::make('config.styles')
                ->label('Travel Style Cards')
                ->visible(fn (Get $get): bool => $get('component_type') === 'travel_styles_grid')
                ->collapsible()
                ->addActionLabel('+ Add Travel Style')
                ->itemLabel(fn (array $state): string => trim((string) ($state['title'] ?? '')) ?: 'Travel Style')
                ->schema([
                    TextInput::make('title')->required()->maxLength(120),
                    TextInput::make('href')->label('Target URL')->default('/tours')->maxLength(255),
                    TextInput::make('tagline')->label('Short Tagline')->maxLength(220)->columnSpanFull(),
                    Select::make('icon')
                        ->label('Overlay Icon (Optional)')
                        ->options(SectionIconRegistry::options())
                        ->searchable()
                        ->placeholder('None'),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('icon_image_url'))
                        ->label('Custom Overlay Icon')
                        ->disk('uploads')
                        ->directory('cms/icons')
                        ->visibility('public')
                        ->imageEditor()
                        ->openable(),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('image'))
                        ->label('Background Image')
                        ->disk('uploads')
                        ->directory('cms/styles')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['16:9', '4:3', null])
                        ->openable(),
                    Toggle::make('featured')->label('Wide Featured Card (2 Columns)')->default(false)->inline(false),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Testimonials Repeater
            Repeater::make('config.items')
                ->label('Traveler Testimonials')
                ->visible(fn (Get $get): bool => $get('component_type') === 'testimonials')
                ->collapsible()
                ->addActionLabel('+ Add Testimonial')
                ->itemLabel(fn (array $state): string => trim((string) ($state['author_name'] ?? '')) ?: 'Testimonial')
                ->schema([
                    TextInput::make('author_name')->label('Traveler Name')->required()->maxLength(100),
                    TextInput::make('author_origin')->label('City / Country')->maxLength(100),
                    TextInput::make('trip_context')->label('Tour / Trek Taken')->maxLength(120),
                    Select::make('rating')
                        ->label('Star Rating')
                        ->options([5 => '5 Stars', 4 => '4 Stars', 3 => '3 Stars', 2 => '2 Stars', 1 => '1 Star'])
                        ->default(5),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('avatar_url'))
                        ->label('Traveler Photo (Optional)')
                        ->disk('uploads')
                        ->directory('cms/avatars')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageEditorAspectRatios(['1:1', null])
                        ->openable(),
                    Toggle::make('is_sample')->label('Sample Badge')->default(false)->inline(false),
                    Textarea::make('quote')->label('Review Quote')->rows(3)->required()->maxLength(500)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // FAQ Repeater
            Repeater::make('config.items')
                ->label('FAQ Questions & Answers')
                ->visible(fn (Get $get): bool => $get('component_type') === 'accordion_faq')
                ->collapsible()
                ->addActionLabel('+ Add FAQ')
                ->itemLabel(fn (array $state): string => trim((string) ($state['question'] ?? '')) ?: 'FAQ Item')
                ->schema([
                    TextInput::make('question')->required()->maxLength(240),
                    Textarea::make('answer_html')->label('Answer')->rows(3)->required(),
                ])
                ->columnSpanFull(),

            // Media Gallery Repeater (Images & Videos)
            Repeater::make('config.images')
                ->label('Gallery Media Items (Photos & Videos)')
                ->visible(fn (Get $get): bool => $get('component_type') === 'image_gallery')
                ->collapsible()
                ->addActionLabel('+ Add Media Item')
                ->itemLabel(fn (array $state): string => (($state['media_type'] ?? 'image') === 'video' ? 'Video: ' : 'Photo: ').($state['caption'] ?? $state['alt'] ?? 'Item'))
                ->schema([
                    Select::make('media_type')
                        ->label('Media Type')
                        ->options([
                            'image' => 'Photo',
                            'video' => 'Video (MP4 / WebM)',
                        ])
                        ->default('image')
                        ->reactive()
                        ->required(),
                    TextInput::make('alt')->label('Alt Text / Title')->maxLength(180),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('url'))
                        ->label(fn (Get $get): string => ($get('media_type') ?? 'image') === 'video' ? 'Video Poster Image (Optional)' : 'Gallery Photo')
                        ->disk('uploads')
                        ->directory('cms/gallery')
                        ->visibility('public')
                        ->imageEditor()
                        ->openable(),
                    FileUpload::make('video_url')
                        ->label('Gallery Video File (MP4 / WebM / MOV, max 50 MB)')
                        ->disk('uploads')
                        ->directory('cms/videos')
                        ->visibility('public')
                        ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                        ->maxSize(51200)
                        ->visible(fn (Get $get): bool => ($get('media_type') ?? 'image') === 'video'),
                    TextInput::make('caption')->maxLength(220)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Social Links Repeater
            Repeater::make('config.links')
                ->label('Social & Community Links')
                ->visible(fn (Get $get): bool => $get('component_type') === 'social_icons')
                ->collapsible()
                ->addActionLabel('+ Add Social Link')
                ->itemLabel(fn (array $state): string => trim((string) ($state['label'] ?? $state['platform'] ?? '')) ?: 'Social Link')
                ->schema([
                    Select::make('platform')
                        ->options([
                            'facebook' => 'Facebook',
                            'instagram' => 'Instagram',
                            'youtube' => 'YouTube',
                            'linkedin' => 'LinkedIn',
                            'whatsapp' => 'WhatsApp',
                        ])
                        ->required(),
                    TextInput::make('label')->required()->maxLength(60),
                    TextInput::make('url')->required()->maxLength(255),
                    Select::make('icon')
                        ->label('Button Icon (Optional)')
                        ->options(SectionIconRegistry::options())
                        ->searchable()
                        ->placeholder('None'),
                    ResponsiveImageFields::allowAllImages(FileUpload::make('icon_image_url'))
                        ->label('Or Custom Social Icon Image')
                        ->disk('uploads')
                        ->directory('cms/icons')
                        ->visibility('public')
                        ->imageEditor()
                        ->openable()
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Destination Grid Repeater
            Repeater::make('config.regions')
                ->label('Highlighted Regions')
                ->visible(fn (Get $get): bool => $get('component_type') === 'destination_grid')
                ->collapsible()
                ->addActionLabel('+ Add Region Card')
                ->itemLabel(fn (array $state): string => trim((string) ($state['name'] ?? '')) ?: 'Region')
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('tag')->label('Tag / Label')->maxLength(60),
                    TextInput::make('highlights')->maxLength(220)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Tours Carousel Custom Items
            Repeater::make('config.items')
                ->label('Curated Tour Cards')
                ->visible(fn (Get $get): bool => $get('component_type') === 'tours_carousel')
                ->collapsible()
                ->addActionLabel('+ Add Tour Card')
                ->itemLabel(fn (array $state): string => trim((string) ($state['title'] ?? '')) ?: 'Tour Card')
                ->schema([
                    TextInput::make('title')->required()->maxLength(160),
                    TextInput::make('region')->maxLength(100),
                    TextInput::make('duration')->maxLength(60),
                    TextInput::make('price_display')->label('Price Text')->maxLength(60),
                    TextInput::make('cta_href')->label('Link URL')->default('/tours')->maxLength(255),
                    Textarea::make('summary')->rows(2)->maxLength(400)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Vehicles Carousel Custom Items
            Repeater::make('config.items')
                ->label('Curated Vehicle Cards')
                ->visible(fn (Get $get): bool => $get('component_type') === 'vehicles_carousel')
                ->collapsible()
                ->addActionLabel('+ Add Vehicle Card')
                ->itemLabel(fn (array $state): string => trim((string) ($state['name'] ?? '')) ?: 'Vehicle Card')
                ->schema([
                    TextInput::make('name')->required()->maxLength(120),
                    TextInput::make('category')->maxLength(80),
                    TextInput::make('seats')->maxLength(40),
                    TextInput::make('fuel_note')->maxLength(140),
                    Textarea::make('summary')->rows(2)->maxLength(300)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Map Embed Coordinates & Markers
            TextInput::make('config.center_lat')
                ->label('Center Latitude')
                ->numeric()
                ->default(35.3)
                ->visible(fn (Get $get): bool => $get('component_type') === 'map_embed'),
            TextInput::make('config.center_lng')
                ->label('Center Longitude')
                ->numeric()
                ->default(75.5)
                ->visible(fn (Get $get): bool => $get('component_type') === 'map_embed'),
            TextInput::make('config.zoom')
                ->label('Initial Zoom (4-16)')
                ->numeric()
                ->minValue(4)
                ->maxValue(16)
                ->default(6)
                ->visible(fn (Get $get): bool => $get('component_type') === 'map_embed'),
            Repeater::make('config.markers')
                ->label('Map Pins / Markers')
                ->visible(fn (Get $get): bool => $get('component_type') === 'map_embed')
                ->collapsible()
                ->addActionLabel('+ Add Map Pin')
                ->schema([
                    TextInput::make('title')->required()->maxLength(120),
                    TextInput::make('region')->maxLength(100),
                    TextInput::make('lat')->numeric()->required(),
                    TextInput::make('lng')->numeric()->required(),
                    Textarea::make('description')->rows(2)->maxLength(220)->columnSpanFull(),
                ])
                ->columns(2)
                ->columnSpanFull(),

            // Contact Form Options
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

            // Developer Raw JSON Override (explicit opt-in so cleared visual fields are never overwritten)
            Toggle::make('show_advanced_json')
                ->label('Advanced: Edit Raw Section JSON')
                ->default(false)
                ->reactive()
                ->columnSpanFull(),
            Textarea::make('config_json')
                ->label('Raw Section Config (JSON)')
                ->rows(6)
                ->visible(fn (Get $get): bool => (bool) $get('show_advanced_json'))
                ->helperText('Optional developer override. Only applied when this toggle is enabled.')
                ->columnSpanFull(),
        ]);
    }

    /**
     * Normalize stored config values before filling Filament form components so uploaded paths preview properly.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public static function normalizeConfigForForm(array $config): array
    {
        $normalized = [];

        foreach ($config as $key => $value) {
            if (is_array($value)) {
                $item = self::normalizeConfigForForm($value);
                if (! isset($item['cta_label']) && isset($item['link_label'])) {
                    $item['cta_label'] = $item['link_label'];
                }
                if (! isset($item['cta_href']) && isset($item['link_href'])) {
                    $item['cta_href'] = $item['link_href'];
                }
                $normalized[$key] = $item;
                continue;
            }

            if (is_string($value) && str_starts_with($value, '/storage/uploads/')) {
                $normalized[$key] = substr($value, strlen('/storage/uploads/'));
                continue;
            }

            $normalized[$key] = $value;
        }

        return $normalized;
    }

    /**
     * Prepare submitted section state for persistence via PageBuilderService or ComponentRegistry.
     *
     * @param  array<string, mixed>  $item
     * @return array{section_key: ?string, component_type: string, is_visible: bool, device_visibility: string, style_preset: string, config: array<string, mixed>}
     */
    public static function normalizeSectionForSave(array $item): array
    {
        $config = is_array($item['config'] ?? null) ? $item['config'] : [];

        // Only merge raw JSON when the user explicitly turned on show_advanced_json
        if ((bool) ($item['show_advanced_json'] ?? false) && filled($item['config_json'] ?? null)) {
            $decoded = json_decode((string) $item['config_json'], true);
            if (is_array($decoded)) {
                $config = $decoded;
            }
        }

        return [
            'section_key' => $item['section_key'] ?? null,
            'component_type' => (string) ($item['component_type'] ?? ''),
            'is_visible' => (bool) ($item['is_visible'] ?? true),
            'device_visibility' => (string) ($item['device_visibility'] ?? 'all'),
            'style_preset' => (string) ($item['style_preset'] ?? 'default'),
            'config' => $config,
        ];
    }
}
