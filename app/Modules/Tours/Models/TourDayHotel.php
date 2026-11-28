<?php

namespace App\Modules\Tours\Models;

use App\Modules\Hotels\Models\Hotel;
use App\Modules\Hotels\Models\HotelRoomType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourDayHotel extends Model
{
    protected $fillable = [
        'tour_itinerary_day_id',
        'tier_key',
        'hotel_id',
        'room_type_id',
        'is_primary',
        'sort_order',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function itineraryDay(): BelongsTo
    {
        return $this->belongsTo(TourItineraryDay::class, 'tour_itinerary_day_id');
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(HotelRoomType::class, 'room_type_id');
    }
}
