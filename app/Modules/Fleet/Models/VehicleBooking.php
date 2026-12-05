<?php

namespace App\Modules\Fleet\Models;

use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VehicleBooking extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_CONFIRMED => 'Confirmed',
        self::STATUS_COMPLETED => 'Completed',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    public const FUEL_MODES = [
        'with_fuel' => 'With Fuel (Driver Included)',
        'without_fuel' => 'Without Fuel (Driver Included)',
    ];

    protected $fillable = [
        'booking_reference',
        'vehicle_id',
        'user_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'pickup_city',
        'route_notes',
        'pickup_date',
        'dropoff_date',
        'days_count',
        'passengers',
        'fuel_mode',
        'currency',
        'daily_rate_pkr',
        'estimated_total_pkr',
        'daily_rate_usd',
        'estimated_total_usd',
        'status',
        'special_requests',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'dropoff_date' => 'date',
            'days_count' => 'integer',
            'passengers' => 'integer',
            'daily_rate_pkr' => 'decimal:2',
            'estimated_total_pkr' => 'decimal:2',
            'daily_rate_usd' => 'decimal:2',
            'estimated_total_usd' => 'decimal:2',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'vehicle_booking_id')->orderByDesc('id');
    }
}
