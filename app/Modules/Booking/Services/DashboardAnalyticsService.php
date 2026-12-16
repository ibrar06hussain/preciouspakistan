<?php

declare(strict_types=1);

namespace App\Modules\Booking\Services;

use App\Filament\Resources\BookingResource;
use App\Filament\Resources\HotelVerificationResource;
use App\Filament\Resources\InquiryResource;
use App\Filament\Resources\InvoiceResource;
use App\Filament\Resources\VehicleBookingResource;
use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Communications\Models\Inquiry;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Models\InvoicePayment;
use App\Modules\Fleet\Models\VehicleBooking;
use App\Modules\Hotels\Models\HotelAvailabilityVerification;
use App\Modules\Tours\Models\Tour;
use App\Shared\Support\DisplayTimezone;
use App\Shared\Support\SvgChartBuilder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

final class DashboardAnalyticsService
{
    /**
     * @var array<string, string>
     */
    public const PERIODS = [
        '7d' => '7 Days',
        '30d' => '30 Days',
        '6m' => '6 Months',
        '12m' => '12 Months',
    ];

    public function normalizePeriod(string $period): string
    {
        return array_key_exists($period, self::PERIODS) ? $period : '30d';
    }

    /**
     * Compute permission-scoped dashboard KPIs, SVG chart series, action queues,
     * 14-day upcoming departures, and recent activity lists for the chosen period.
     *
     * @return array<string, mixed>
     */
    public function forStaff(User $user, string $period = '30d'): array
    {
        $period = $this->normalizePeriod($period);
        $tz = DisplayTimezone::timezone();
        $now = CarbonImmutable::now($tz);

        $window = $this->buildWindowAndBuckets($now, $period);
        $curStartUtc = $window['current_start']->utc();
        $curEndUtc = $window['current_end']->utc();
        $prevStartUtc = $window['previous_start']->utc();
        $prevEndUtc = $window['previous_end']->utc();

        $canBookings = $user->can('bookings.view');
        $canInvoices = $user->can('invoices.view');
        $canVehicles = $user->can('vehicles.view');
        $canHotels = $user->can('hotels.view');
        $canInquiries = $user->can('inquiries.view');

        $kpis = [];
        $charts = [];

        $tourBookingBuckets = array_fill_keys($window['bucket_keys'], 0);
        $carBookingBuckets = array_fill_keys($window['bucket_keys'], 0);

        if ($canBookings) {
            $currentBookings = Booking::query()
                ->whereBetween('created_at', [$curStartUtc, $curEndUtc])
                ->get(['id', 'booking_status', 'created_at']);

            $previousBookingsCount = Booking::query()
                ->whereBetween('created_at', [$prevStartUtc, $prevEndUtc])
                ->count();

            $confirmedInPeriod = $currentBookings->where('booking_status', Booking::STATUS_CONFIRMED)->count();
            $currentCount = $currentBookings->count();

            foreach ($currentBookings as $row) {
                $bKey = $this->bucketKeyFor($row->created_at, $tz, $window['granularity']);
                if (array_key_exists($bKey, $tourBookingBuckets)) {
                    $tourBookingBuckets[$bKey]++;
                }
            }

            $kpis['bookings'] = [
                'label' => 'Tour & Trek Bookings',
                'value' => $currentCount,
                'display_value' => number_format($currentCount),
                'previous' => $previousBookingsCount,
                'delta_percent' => $this->computeDelta($currentCount, $previousBookingsCount),
                'sub_label' => "{$confirmedInPeriod} confirmed in period",
                'url' => BookingResource::getUrl('index'),
                'icon' => 'heroicon-o-calendar-days',
            ];
        }

        if ($canInvoices) {
            $currentPayments = InvoicePayment::query()
                ->whereBetween('paid_at', [$curStartUtc, $curEndUtc])
                ->get(['currency', 'amount', 'paid_at']);

            $previousPkr = (float) InvoicePayment::query()
                ->where('currency', 'PKR')
                ->whereBetween('paid_at', [$prevStartUtc, $prevEndUtc])
                ->sum('amount');

            $previousUsd = (float) InvoicePayment::query()
                ->where('currency', 'USD')
                ->whereBetween('paid_at', [$prevStartUtc, $prevEndUtc])
                ->sum('amount');

            $currentPkr = 0.0;
            $currentUsd = 0.0;
            $pkrBuckets = array_fill_keys($window['bucket_keys'], 0.0);
            $usdBuckets = array_fill_keys($window['bucket_keys'], 0.0);

            foreach ($currentPayments as $payment) {
                $amt = (float) $payment->amount;
                $bKey = $this->bucketKeyFor($payment->paid_at, $tz, $window['granularity']);

                if ($payment->currency === 'USD') {
                    $currentUsd += $amt;
                    if (array_key_exists($bKey, $usdBuckets)) {
                        $usdBuckets[$bKey] += $amt;
                    }
                } else {
                    $currentPkr += $amt;
                    if (array_key_exists($bKey, $pkrBuckets)) {
                        $pkrBuckets[$bKey] += $amt;
                    }
                }
            }

            $openInvoicesCount = Invoice::query()
                ->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIAL, Invoice::STATUS_OVERDUE])
                ->count();

            $kpis['revenue'] = [
                'label' => 'Revenue Collected',
                'value' => round($currentPkr, 2),
                'display_value' => 'PKR '.number_format($currentPkr, 0),
                'usd_value' => round($currentUsd, 2),
                'usd_display' => 'USD '.number_format($currentUsd, 2),
                'previous' => round($previousPkr, 2),
                'usd_previous' => round($previousUsd, 2),
                'delta_percent' => $this->computeDelta($currentPkr, $previousPkr),
                'sub_label' => "{$openInvoicesCount} open invoice(s) due",
                'url' => InvoiceResource::getUrl('index'),
                'icon' => 'heroicon-o-banknotes',
            ];

            $charts['revenue'] = SvgChartBuilder::dualLine(
                labels: $window['bucket_labels'],
                primaryValues: array_values($pkrBuckets),
                secondaryValues: array_values($usdBuckets),
            );
        }

        if ($canVehicles) {
            $currentCarBookings = VehicleBooking::query()
                ->whereBetween('created_at', [$curStartUtc, $curEndUtc])
                ->get(['id', 'status', 'created_at']);

            $previousCarsCount = VehicleBooking::query()
                ->whereBetween('created_at', [$prevStartUtc, $prevEndUtc])
                ->count();

            $pendingCarsNow = VehicleBooking::query()
                ->where('status', VehicleBooking::STATUS_PENDING)
                ->count();

            foreach ($currentCarBookings as $vb) {
                $bKey = $this->bucketKeyFor($vb->created_at, $tz, $window['granularity']);
                if (array_key_exists($bKey, $carBookingBuckets)) {
                    $carBookingBuckets[$bKey]++;
                }
            }

            $carCount = $currentCarBookings->count();
            $kpis['car_rentals'] = [
                'label' => 'Car Rentals',
                'value' => $carCount,
                'display_value' => number_format($carCount),
                'previous' => $previousCarsCount,
                'delta_percent' => $this->computeDelta($carCount, $previousCarsCount),
                'sub_label' => "{$pendingCarsNow} pending confirmation",
                'url' => VehicleBookingResource::getUrl('index'),
                'icon' => 'heroicon-o-truck',
            ];
        }

        if ($canBookings || $canVehicles) {
            $charts['bookings'] = SvgChartBuilder::stackedBars(
                labels: $window['bucket_labels'],
                primaryValues: array_values($tourBookingBuckets),
                secondaryValues: array_values($carBookingBuckets),
            );
        }

        if ($canInquiries) {
            $currentInquiriesCount = Inquiry::query()
                ->whereBetween('created_at', [$curStartUtc, $curEndUtc])
                ->count();

            $previousInquiriesCount = Inquiry::query()
                ->whereBetween('created_at', [$prevStartUtc, $prevEndUtc])
                ->count();

            $newInquiriesNow = Inquiry::query()
                ->where('status', Inquiry::STATUS_NEW)
                ->count();

            $kpis['inquiries'] = [
                'label' => 'Customer Inquiries',
                'value' => $currentInquiriesCount,
                'display_value' => number_format($currentInquiriesCount),
                'previous' => $previousInquiriesCount,
                'delta_percent' => $this->computeDelta($currentInquiriesCount, $previousInquiriesCount),
                'sub_label' => "{$newInquiriesNow} awaiting reply",
                'url' => InquiryResource::getUrl('index'),
                'icon' => 'heroicon-o-inbox-stack',
            ];
        }

        $actionQueue = $this->buildActionQueue($canHotels, $canInvoices, $canInquiries, $canVehicles, $canBookings);
        $upcoming = $this->buildUpcomingDepartures($now, $canBookings, $canVehicles);

        return [
            'period' => $period,
            'period_label' => self::PERIODS[$period],
            'granularity' => $window['granularity'],
            'bucket_count' => count($window['bucket_keys']),
            'includes_sample_data' => Tour::query()->where('is_sample_content', true)->exists()
                || Booking::query()->where('is_sample_content', true)->exists(),
            'kpis' => $kpis,
            'charts' => $charts,
            'action_queue' => $actionQueue,
            'today_summary' => $this->summarizeQueue($actionQueue),
            'upcoming' => $upcoming,
            'recent' => [
                'bookings' => $canBookings ? Booking::query()->with('tour')->latest()->limit(6)->get() : collect(),
                'vehicle_bookings' => $canVehicles ? VehicleBooking::query()->with('vehicle')->latest()->limit(6)->get() : collect(),
                'inquiries' => $canInquiries ? Inquiry::query()->latest()->limit(6)->get() : collect(),
            ],
        ];
    }

    /**
     * @return array{
     *   granularity: string,
     *   current_start: CarbonImmutable,
     *   current_end: CarbonImmutable,
     *   previous_start: CarbonImmutable,
     *   previous_end: CarbonImmutable,
     *   bucket_keys: list<string>,
     *   bucket_labels: list<string>
     * }
     */
    private function buildWindowAndBuckets(CarbonImmutable $now, string $period): array
    {
        $bucketKeys = [];
        $bucketLabels = [];

        if ($period === '7d') {
            $currentStart = $now->subDays(6)->startOfDay();
            $currentEnd = $now->endOfDay();
            $previousStart = $currentStart->subDays(7);
            $previousEnd = $currentStart->subSecond();
            $granularity = 'day';

            for ($i = 0; $i < 7; $i++) {
                $d = $currentStart->addDays($i);
                $bucketKeys[] = $d->format('Y-m-d');
                $bucketLabels[] = $d->format('D j');
            }
        } elseif ($period === '30d') {
            $currentStart = $now->subDays(29)->startOfDay();
            $currentEnd = $now->endOfDay();
            $previousStart = $currentStart->subDays(30);
            $previousEnd = $currentStart->subSecond();
            $granularity = 'day';

            for ($i = 0; $i < 30; $i++) {
                $d = $currentStart->addDays($i);
                $bucketKeys[] = $d->format('Y-m-d');
                $bucketLabels[] = $d->format('M j');
            }
        } elseif ($period === '6m') {
            $currentStart = $now->startOfMonth()->subMonths(5)->startOfDay();
            $currentEnd = $now->endOfDay();
            $previousStart = $currentStart->subMonths(6);
            $previousEnd = $currentStart->subSecond();
            $granularity = 'month';

            for ($i = 0; $i < 6; $i++) {
                $m = $currentStart->addMonths($i);
                $bucketKeys[] = $m->format('Y-m');
                $bucketLabels[] = $m->format('M');
            }
        } else {
            $currentStart = $now->startOfMonth()->subMonths(11)->startOfDay();
            $currentEnd = $now->endOfDay();
            $previousStart = $currentStart->subMonths(12);
            $previousEnd = $currentStart->subSecond();
            $granularity = 'month';

            for ($i = 0; $i < 12; $i++) {
                $m = $currentStart->addMonths($i);
                $bucketKeys[] = $m->format('Y-m');
                $bucketLabels[] = $m->format('M');
            }
        }

        return [
            'granularity' => $granularity,
            'current_start' => $currentStart,
            'current_end' => $currentEnd,
            'previous_start' => $previousStart,
            'previous_end' => $previousEnd,
            'bucket_keys' => $bucketKeys,
            'bucket_labels' => $bucketLabels,
        ];
    }

    private function bucketKeyFor(mixed $timestamp, string $tz, string $granularity): string
    {
        if (! $timestamp) {
            return '';
        }

        $carbon = $timestamp instanceof Carbon || $timestamp instanceof CarbonImmutable
            ? $timestamp->setTimezone($tz)
            : CarbonImmutable::parse((string) $timestamp, 'UTC')->setTimezone($tz);

        return $granularity === 'month' ? $carbon->format('Y-m') : $carbon->format('Y-m-d');
    }

    private function computeDelta(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    /**
     * @return list<array{label: string, count: int, url: string, tone: string}>
     */
    private function buildActionQueue(
        bool $canHotels,
        bool $canInvoices,
        bool $canInquiries,
        bool $canVehicles,
        bool $canBookings,
    ): array {
        $queue = [];

        if ($canHotels) {
            $queue[] = [
                'label' => 'Pending Hotel Checks',
                'count' => HotelAvailabilityVerification::query()->where('status', HotelAvailabilityVerification::STATUS_PENDING)->count(),
                'url' => HotelVerificationResource::getUrl('index'),
                'tone' => 'warning',
            ];
        }

        if ($canBookings) {
            $queue[] = [
                'label' => 'Bookings Awaiting Action',
                'count' => Booking::query()
                    ->whereIn('booking_status', [
                        Booking::STATUS_REQUESTED,
                        Booking::STATUS_PENDING_VERIFICATION,
                        Booking::STATUS_AWAITING_PAYMENT,
                    ])
                    ->count(),
                'url' => BookingResource::getUrl('index'),
                'tone' => 'warning',
            ];
        }

        if ($canVehicles) {
            $queue[] = [
                'label' => 'Pending Car Requests',
                'count' => VehicleBooking::query()->where('status', VehicleBooking::STATUS_PENDING)->count(),
                'url' => VehicleBookingResource::getUrl('index'),
                'tone' => 'warning',
            ];
        }

        if ($canInquiries) {
            $queue[] = [
                'label' => 'New Inquiries',
                'count' => Inquiry::query()->where('status', Inquiry::STATUS_NEW)->count(),
                'url' => InquiryResource::getUrl('index'),
                'tone' => 'danger',
            ];
        }

        if ($canInvoices) {
            $queue[] = [
                'label' => 'Open Invoices',
                'count' => Invoice::query()
                    ->whereIn('status', [Invoice::STATUS_ISSUED, Invoice::STATUS_PARTIAL, Invoice::STATUS_OVERDUE])
                    ->count(),
                'url' => InvoiceResource::getUrl('index'),
                'tone' => 'info',
            ];
        }

        return $queue;
    }

    /**
     * @param  list<array{label: string, count: int, url: string, tone: string}>  $queue
     */
    private function summarizeQueue(array $queue): string
    {
        $active = [];
        foreach ($queue as $item) {
            if ($item['count'] > 0) {
                $active[] = $item['count'].' '.strtolower($item['label']);
            }
        }

        if ($active === []) {
            return 'All operational queues are clear right now.';
        }

        return 'Today at a glance: '.implode(' · ', array_slice($active, 0, 3)).'.';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildUpcomingDepartures(CarbonImmutable $now, bool $canBookings, bool $canVehicles): array
    {
        $today = $now->toDateString();
        $horizon = $now->addDays(14)->toDateString();
        $items = [];

        if ($canBookings) {
            $upcomingTours = Booking::query()
                ->with('tour')
                ->whereBetween('start_date', [$today, $horizon])
                ->where('booking_status', '!=', Booking::STATUS_CANCELLED)
                ->orderBy('start_date')
                ->limit(8)
                ->get();

            foreach ($upcomingTours as $booking) {
                $date = CarbonImmutable::parse($booking->start_date);
                $items[] = [
                    'date' => $date->toDateString(),
                    'day_label' => $date->format('d'),
                    'month_label' => strtoupper($date->format('M')),
                    'customer_name' => $booking->customer_name,
                    'title' => $booking->tour?->title ?? 'Custom Tour',
                    'type' => 'Tour/Trek',
                    'reference' => $booking->booking_reference,
                    'status_label' => Booking::BOOKING_STATUSES[$booking->booking_status] ?? ucfirst((string) $booking->booking_status),
                    'url' => BookingResource::getUrl('edit', ['record' => $booking]),
                ];
            }
        }

        if ($canVehicles) {
            $upcomingCars = VehicleBooking::query()
                ->with('vehicle')
                ->whereBetween('pickup_date', [$today, $horizon])
                ->where('status', '!=', VehicleBooking::STATUS_CANCELLED)
                ->orderBy('pickup_date')
                ->limit(8)
                ->get();

            foreach ($upcomingCars as $vb) {
                $date = CarbonImmutable::parse($vb->pickup_date);
                $items[] = [
                    'date' => $date->toDateString(),
                    'day_label' => $date->format('d'),
                    'month_label' => strtoupper($date->format('M')),
                    'customer_name' => $vb->customer_name,
                    'title' => $vb->vehicle?->name ?? 'Fleet Vehicle',
                    'type' => 'Car Rental',
                    'reference' => $vb->booking_reference,
                    'status_label' => VehicleBooking::STATUSES[$vb->status] ?? ucfirst((string) $vb->status),
                    'url' => VehicleBookingResource::getUrl('edit', ['record' => $vb]),
                ];
            }
        }

        usort($items, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));

        return array_slice($items, 0, 8);
    }
}
