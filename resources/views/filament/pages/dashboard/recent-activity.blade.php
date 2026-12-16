@php
    $recent = $analytics['recent'] ?? [];
    $canBookings = (bool) auth()->user()?->can('bookings.view');
    $canVehicles = (bool) auth()->user()?->can('vehicles.view');
    $canInquiries = (bool) auth()->user()?->can('inquiries.view');

    $defaultTab = match (true) {
        $canBookings => 'bookings',
        $canVehicles => 'vehicles',
        $canInquiries => 'inquiries',
        default => null,
    };
@endphp

@if ($defaultTab !== null)
    <div class="pp-dash-card p-5 space-y-4" x-data="{ tab: '{{ $defaultTab }}' }">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-bold text-gray-950 dark:text-white">Recent Activity</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400">Latest records across queues</p>
            </div>
        </div>

        <div class="flex flex-wrap gap-1.5 rounded-xl bg-gray-100 dark:bg-gray-800/80 p-1" role="tablist">
            @if ($canBookings)
                <button
                    type="button"
                    @click="tab = 'bookings'"
                    :class="tab === 'bookings' ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                    class="flex-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer"
                >
                    Tours ({{ $recent['bookings']->count() }})
                </button>
            @endif

            @if ($canVehicles)
                <button
                    type="button"
                    @click="tab = 'vehicles'"
                    :class="tab === 'vehicles' ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                    class="flex-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer"
                >
                    Cars ({{ $recent['vehicle_bookings']->count() }})
                </button>
            @endif

            @if ($canInquiries)
                <button
                    type="button"
                    @click="tab = 'inquiries'"
                    :class="tab === 'inquiries' ? 'bg-white dark:bg-gray-900 text-gray-950 dark:text-white shadow-xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white'"
                    class="flex-1 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition cursor-pointer"
                >
                    Inquiries ({{ $recent['inquiries']->count() }})
                </button>
            @endif
        </div>

        @if ($canBookings)
            <div x-show="tab === 'bookings'" class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($recent['bookings'] as $booking)
                    <a href="{{ \App\Filament\Resources\BookingResource::getUrl('edit', ['record' => $booking]) }}" class="flex items-center justify-between gap-3 py-2.5 -mx-2 px-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                                {{ $booking->customer_name }} &middot; <span class="text-xs font-mono text-gray-500">{{ $booking->booking_reference }}</span>
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $booking->tour?->title ?? 'Custom Tour' }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-block rounded-full bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-200 px-2 py-0.5 text-[11px] font-semibold">
                                {{ \App\Modules\Booking\Models\Booking::BOOKING_STATUSES[$booking->booking_status] ?? ucfirst((string) $booking->booking_status) }}
                            </span>
                            <p class="mt-0.5 text-xs font-bold text-gray-700 dark:text-gray-200">
                                {{ $booking->currency }} {{ number_format((float) $booking->total_amount, 0) }}
                            </p>
                        </div>
                    </a>
                @empty
                    <p class="py-4 text-center text-sm text-gray-500 dark:text-gray-400">No tour or trek bookings yet.</p>
                @endforelse
            </div>
        @endif

        @if ($canVehicles)
            <div x-show="tab === 'vehicles'" x-cloak class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($recent['vehicle_bookings'] as $vb)
                    <a href="{{ \App\Filament\Resources\VehicleBookingResource::getUrl('edit', ['record' => $vb]) }}" class="flex items-center justify-between gap-3 py-2.5 -mx-2 px-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                                {{ $vb->customer_name }} &middot; <span class="text-xs font-mono text-gray-500">{{ $vb->booking_reference }}</span>
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $vb->vehicle?->name ?? 'Fleet Vehicle' }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-block rounded-full bg-emerald-100 text-emerald-900 dark:bg-emerald-900/40 dark:text-emerald-200 px-2 py-0.5 text-[11px] font-semibold">
                                {{ \App\Modules\Fleet\Models\VehicleBooking::STATUSES[$vb->status] ?? ucfirst((string) $vb->status) }}
                            </span>
                            <p class="mt-0.5 text-xs font-bold text-gray-700 dark:text-gray-200">
                                {{ $vb->currency }} {{ number_format((float) ($vb->currency === 'USD' ? $vb->estimated_total_usd : $vb->estimated_total_pkr), 0) }}
                            </p>
                        </div>
                    </a>
                @empty
                    <p class="py-4 text-center text-sm text-gray-500 dark:text-gray-400">No car rentals yet.</p>
                @endforelse
            </div>
        @endif

        @if ($canInquiries)
            <div x-show="tab === 'inquiries'" x-cloak class="divide-y divide-gray-100 dark:divide-gray-800">
                @forelse ($recent['inquiries'] as $inq)
                    <a href="{{ \App\Filament\Resources\InquiryResource::getUrl('edit', ['record' => $inq]) }}" class="flex items-start justify-between gap-3 py-2.5 -mx-2 px-2 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">
                                {{ $inq->name }} <span class="text-xs font-normal text-gray-500">&lt;{{ $inq->email }}&gt;</span>
                            </p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                {{ \Illuminate\Support\Str::limit((string) $inq->message, 80) }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200 px-2 py-0.5 text-[11px] font-semibold">
                            {{ \App\Modules\Communications\Models\Inquiry::STATUSES[$inq->status] ?? ucfirst((string) $inq->status) }}
                        </span>
                    </a>
                @empty
                    <p class="py-4 text-center text-sm text-gray-500 dark:text-gray-400">No customer inquiries yet.</p>
                @endforelse
            </div>
        @endif
    </div>
@endif
