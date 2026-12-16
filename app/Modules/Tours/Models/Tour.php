<?php

namespace App\Modules\Tours\Models;

use App\Models\User;
use App\Modules\Destinations\Models\Destination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tour extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_ARCHIVED = 'archived';

    public const PRICING_FIXED = 'fixed';

    public const PRICING_PER_PERSON = 'per_person';

    public const PRICING_CUSTOM_QUOTE = 'custom_quote';

    public const CATEGORIES = [
        'sightseeing' => 'Sightseeing',
        'trekking' => 'Trekking & Adventure',
        'culture' => 'Culture & Heritage',
        'honeymoon' => 'Honeymoon & Couples',
        'family' => 'Family Tour',
        'corporate' => 'Corporate Tours',
        'luxury' => 'Luxury Tours',
        'religious' => 'Religious Tours',
        'historical' => 'Historical Tours',
        'group' => 'Group Expedition',
        'custom' => 'Custom Private Tour',
    ];

    public const TOUR_ONLY_CATEGORIES = [
        'sightseeing' => 'Sightseeing',
        'culture' => 'Culture & Heritage',
        'honeymoon' => 'Honeymoon & Couples',
        'family' => 'Family Tour',
        'corporate' => 'Corporate Tours',
        'luxury' => 'Luxury Tours',
        'religious' => 'Religious Tours',
        'historical' => 'Historical Tours',
        'group' => 'Group Expedition',
        'custom' => 'Custom Private Tour',
    ];

    /**
     * Dedicated SEO landing pages for the 5 featured Tours submenu categories.
     *
     * @var array<string, array{slug: string, category: string, label: string, badge: string, heading: string, intro: string, seo_title: string, seo_description: string}>
     */
    public const CATEGORY_LANDING_PAGES = [
        'family-tour' => [
            'slug' => 'family-tour',
            'category' => 'family',
            'label' => 'Family Tour',
            'badge' => 'Family-Friendly Pakistan Holidays',
            'heading' => 'Family Tour Packages in Pakistan',
            'intro' => 'Safe, comfortably paced Northern Pakistan holidays with spacious company vehicles, verified family rooms, child-friendly sightseeing stops, and transparent pricing.',
            'seo_title' => 'Family Tour Packages in Pakistan — Precious Pakistan',
            'seo_description' => 'Book curated Pakistan family tour packages to Hunza, Skardu, Swat, and Naran with dedicated company drivers and family-friendly stays.',
        ],
        'corporate-tours' => [
            'slug' => 'corporate-tours',
            'category' => 'corporate',
            'label' => 'Corporate Tours',
            'badge' => 'Executive Retreats & Team Offsites',
            'heading' => 'Corporate Tours & Executive Retreats',
            'intro' => 'Seamless company retreats, team-building mountain offsites, and conference logistics with group coasters, backup-power stays, and formal PKR/USD invoicing.',
            'seo_title' => 'Corporate Tours & Team Retreats in Pakistan — Precious Pakistan',
            'seo_description' => 'Organize corporate tours, executive retreats, and team offsites across Northern Pakistan with managed fleet and verified hotels.',
        ],
        'luxury-tours' => [
            'slug' => 'luxury-tours',
            'category' => 'luxury',
            'label' => 'Luxury Tours',
            'badge' => 'Chauffeur-Driven Signature Journeys',
            'heading' => 'Luxury Tours Across Pakistan',
            'intro' => 'Handpicked heritage & mountain resorts, private 4x4 SUVs, optional domestic flight upgrades, and bespoke concierge service across Hunza, Skardu, Swat, and Lahore.',
            'seo_title' => 'Luxury Pakistan Tour Packages — Precious Pakistan',
            'seo_description' => 'Experience luxury tours in Pakistan with premium mountain resorts, private chauffeur-driven SUVs, and tailor-made itineraries.',
        ],
        'religious-tours' => [
            'slug' => 'religious-tours',
            'category' => 'religious',
            'label' => 'Religious Tours',
            'badge' => 'Sacred Heritage & Pilgrimage Journeys',
            'heading' => 'Religious & Pilgrimage Tours in Pakistan',
            'intro' => 'Respectful, expertly guided Sikh Gurdwara Yatras, Buddhist Gandhara heritage trails, and historic Sufi & Islamic spiritual circuits across Pakistan.',
            'seo_title' => 'Religious & Pilgrimage Tours in Pakistan — Precious Pakistan',
            'seo_description' => 'Guided Sikh, Buddhist, and Islamic heritage & religious tours across Kartarpur, Nankana Sahib, Taxila, Swat, and Multan.',
        ],
        'historical-tours' => [
            'slug' => 'historical-tours',
            'category' => 'historical',
            'label' => 'Historical Tours',
            'badge' => 'Indus Valley, Mughal & Silk Road Heritage',
            'heading' => 'Historical & Heritage Tours in Pakistan',
            'intro' => 'Trace 5,000 years of civilization from Mohenjo-daro, Taxila, and Rohtas Fort to Lahore’s Mughal monuments and the ancient Silk Road forts of Baltit and Altit.',
            'seo_title' => 'Historical & Cultural Heritage Tours in Pakistan — Precious Pakistan',
            'seo_description' => 'Discover Pakistan historical tours covering Taxila, Mohenjo-daro, Lahore Fort, Rohtas Fort, and ancient Silk Road valleys.',
        ],
    ];

    public const TREK_GRADES = [
        'easy_to_moderate' => 'Easy to Moderate',
        'moderate_to_hard' => 'Moderate to Hard',
        'hard_to_technical' => 'Hard to Technical',
    ];

    public const DIFFICULTIES = [
        'easy' => 'Easy',
        'moderate' => 'Moderate',
        'challenging' => 'Challenging',
        'expedition' => 'High-Altitude Expedition',
    ];

    public const PRICING_MODELS = [
        self::PRICING_PER_PERSON => 'Per Person',
        self::PRICING_FIXED => 'Fixed Package Rate',
        self::PRICING_CUSTOM_QUOTE => 'Custom Quotation (Request Quote)',
    ];

    protected $fillable = [
        'code',
        'title',
        'slug',
        'category',
        'tour_categories',
        'status',
        'published_at',
        'duration_days',
        'duration_nights',
        'min_guests',
        'max_guests',
        'booking_lead_days',
        'booking_window_days',
        'difficulty',
        'trek_grade',
        'max_altitude',
        'best_season',
        'languages',
        'pickup_location',
        'dropoff_location',
        'departure_cities',
        'summary',
        'description_html',
        'highlights',
        'inclusions',
        'exclusions',
        'cancellation_policy_html',
        'faqs',
        'hero_image_url',
        'hero_image_mobile_url',
        'gallery',
        'pricing_model',
        'base_price_pkr',
        'base_price_usd',
        'includes_base_accommodation',
        'requires_company_vehicle',
        'supports_hotel_selection',
        'supports_nomad_addon',
        'supports_flight_option',
        'is_featured',
        'is_sample_content',
        'seo_title',
        'seo_description',
        'canonical_url',
        'og_image_url',
        'noindex',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'duration_days' => 'integer',
            'duration_nights' => 'integer',
            'min_guests' => 'integer',
            'max_guests' => 'integer',
            'booking_lead_days' => 'integer',
            'booking_window_days' => 'integer',
            'languages' => 'array',
            'departure_cities' => 'array',
            'highlights' => 'array',
            'inclusions' => 'array',
            'exclusions' => 'array',
            'faqs' => 'array',
            'gallery' => 'array',
            'tour_categories' => 'array',
            'base_price_pkr' => 'decimal:2',
            'base_price_usd' => 'decimal:2',
            'includes_base_accommodation' => 'boolean',
            'requires_company_vehicle' => 'boolean',
            'supports_hotel_selection' => 'boolean',
            'supports_nomad_addon' => 'boolean',
            'supports_flight_option' => 'boolean',
            'is_featured' => 'boolean',
            'is_sample_content' => 'boolean',
            'noindex' => 'boolean',
        ];
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(Destination::class, 'tour_destinations', 'tour_id', 'destination_id')
            ->withPivot(['sort_order', 'is_primary'])
            ->orderBy('tour_destinations.sort_order');
    }

    public function itineraryDays(): HasMany
    {
        return $this->hasMany(TourItineraryDay::class, 'tour_id')->orderBy('day_number');
    }

    public function stays(): HasMany
    {
        return $this->hasMany(TourStay::class, 'tour_id')->orderBy('stay_order')->orderBy('check_in_day');
    }

    public function packageTiers(): HasMany
    {
        return $this->hasMany(TourPackageTier::class, 'tour_id')->orderBy('sort_order');
    }

    public function departures(): HasMany
    {
        return $this->hasMany(TourDeparture::class, 'tour_id')->orderBy('start_date');
    }

    public function openDepartures(): HasMany
    {
        return $this->departures()
            ->where('status', TourDeparture::STATUS_OPEN)
            ->whereDate('start_date', '>=', now()->toDateString());
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    public function isTrek(): bool
    {
        return $this->category === 'trekking';
    }

    public function trekGradeLabel(): string
    {
        if (filled($this->trek_grade) && isset(self::TREK_GRADES[$this->trek_grade])) {
            return self::TREK_GRADES[$this->trek_grade];
        }

        return match ($this->difficulty) {
            'easy', 'moderate' => self::TREK_GRADES['easy_to_moderate'],
            'challenging' => self::TREK_GRADES['moderate_to_hard'],
            'expedition' => self::TREK_GRADES['hard_to_technical'],
            default => self::DIFFICULTIES[$this->difficulty] ?? ucfirst((string) $this->difficulty),
        };
    }

    public function publicUrl(): string
    {
        if ($this->isTrek() && \Illuminate\Support\Facades\Route::has('treks.show')) {
            return route('treks.show', ['slug' => $this->slug]);
        }

        return route('tours.show', ['slug' => $this->slug]);
    }

    /**
     * Return all assigned category keys (primary + additional tour_categories) without duplicates.
     *
     * @return list<string>
     */
    public function allCategoryKeys(): array
    {
        $extra = is_array($this->tour_categories) ? $this->tour_categories : [];

        return array_values(array_unique(array_filter(array_merge(
            [$this->category],
            $extra
        ), fn ($v): bool => is_string($v) && $v !== '')));
    }

    /**
     * Format authoritative starting price or strictly return "Request Quote" when unknown/custom.
     * NEVER displays $0 or PKR 0.
     */
    public function displayPrice(string $currency = 'PKR'): string
    {
        if ($this->pricing_model === self::PRICING_CUSTOM_QUOTE) {
            return 'Request Quote';
        }

        $currency = strtoupper($currency);
        $raw = $currency === 'USD' ? $this->base_price_usd : $this->base_price_pkr;

        if ($raw === null || bccomp((string) $raw, '0.00', 2) <= 0) {
            // Fall back to alternate currency if available; otherwise Request Quote.
            $fallbackCurrency = $currency === 'USD' ? 'PKR' : 'USD';
            $fallback = $fallbackCurrency === 'USD' ? $this->base_price_usd : $this->base_price_pkr;

            if ($fallback === null || bccomp((string) $fallback, '0.00', 2) <= 0) {
                return 'Request Quote';
            }

            $currency = $fallbackCurrency;
            $raw = $fallback;
        }

        $formatted = $currency === 'USD'
            ? 'USD '.number_format((float) $raw, 2)
            : 'PKR '.number_format((float) $raw, 0);

        $unit = $this->pricing_model === self::PRICING_PER_PERSON ? ' / person' : ' / package';

        return 'From '.$formatted.$unit;
    }
}
