<?php

namespace App\Modules\Tours\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourPackageTier extends Model
{
    public const TIER_DELUXE = 'deluxe';

    public const TIER_LUXURY = 'luxury';

    public const TIER_PREMIUM = 'premium';

    public const TIERS = [
        self::TIER_DELUXE => 'Deluxe',
        self::TIER_LUXURY => 'Luxury',
        self::TIER_PREMIUM => 'Premium',
    ];

    protected $fillable = [
        'tour_id',
        'tier_key',
        'label',
        'tagline',
        'price_per_person_pkr',
        'price_per_person_usd',
        'extra_room_supplement_pkr',
        'extra_room_supplement_usd',
        'flight_supplement_pkr',
        'flight_supplement_usd',
        'included_vehicle_label',
        'highlights',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_per_person_pkr' => 'decimal:2',
            'price_per_person_usd' => 'decimal:2',
            'extra_room_supplement_pkr' => 'decimal:2',
            'extra_room_supplement_usd' => 'decimal:2',
            'flight_supplement_pkr' => 'decimal:2',
            'flight_supplement_usd' => 'decimal:2',
            'highlights' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function tour(): BelongsTo
    {
        return $this->belongsTo(Tour::class, 'tour_id');
    }

    public function priceForCurrency(string $currency): ?string
    {
        $val = strtoupper($currency) === 'USD' ? $this->price_per_person_usd : $this->price_per_person_pkr;

        return $val !== null ? number_format((float) $val, 2, '.', '') : null;
    }

    public function extraRoomSupplementForCurrency(string $currency): string
    {
        $val = strtoupper($currency) === 'USD' ? $this->extra_room_supplement_usd : $this->extra_room_supplement_pkr;

        return number_format((float) ($val ?? 0), 2, '.', '');
    }

    public function flightSupplementForCurrency(string $currency): string
    {
        $val = strtoupper($currency) === 'USD' ? $this->flight_supplement_usd : $this->flight_supplement_pkr;

        return number_format((float) ($val ?? 0), 2, '.', '');
    }
}
