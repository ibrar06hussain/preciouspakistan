<?php

namespace App\Filament\Resources\BookingResource\Pages;

use App\Filament\Resources\BookingResource;
use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Communications\Models\Inquiry;
use App\Modules\Finance\Services\BookingInvoiceDispatchService;
use App\Modules\Tours\Models\Tour;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    public ?int $sourceInquiryId = null;

    public function mount(): void
    {
        parent::mount();

        $inquiryId = request()->integer('inquiry_id');
        if ($inquiryId > 0) {
            $inquiry = Inquiry::query()->find($inquiryId);
            if ($inquiry !== null) {
                $this->sourceInquiryId = $inquiry->id;

                $matchedTourId = $inquiry->tour_id;
                if (! $matchedTourId && filled($inquiry->message)) {
                    $msgLower = strtolower($inquiry->message);
                    $matched = Tour::query()->get(['id', 'title'])->first(
                        fn (Tour $t): bool => str_contains($msgLower, strtolower($t->title))
                    );
                    $matchedTourId = $matched?->id;
                }

                $this->form->fill([
                    'booking_reference' => 'PP-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                    'tour_id' => $matchedTourId,
                    'customer_name' => $inquiry->name,
                    'customer_email' => $inquiry->email,
                    'customer_phone' => $inquiry->phone,
                    'booking_status' => Booking::STATUS_AWAITING_PAYMENT,
                    'payment_status' => Booking::PAYMENT_UNPAID,
                    'currency' => 'USD',
                    'guests_count' => 2,
                    'rooms_count' => 1,
                    'travel_mode' => 'by_road',
                    'start_date' => now()->addDays(14)->toDateString(),
                    'end_date' => now()->addDays(20)->toDateString(),
                    'subtotal' => '0.00',
                    'discount_amount' => '0.00',
                    'tax_rate_percent' => '0.000',
                    'tax_amount' => '0.00',
                    'total_amount' => '0.00',
                    'customer_notes' => trim(($inquiry->preferred_dates ? "Preferred Dates: {$inquiry->preferred_dates}\n" : '').(string) $inquiry->message),
                    'generate_invoice_and_email' => true,
                ]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['idempotency_key'] = (string) Str::uuid();
        $data['booking_reference'] = strtoupper(trim((string) ($data['booking_reference'] ?: 'PP-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)))));
        $data['package_tier'] = filled($data['package_tier'] ?? null) ? $data['package_tier'] : null;
        $data['pricing_snapshot'] = [
            'source' => $this->sourceInquiryId ? 'admin_inquiry_conversion' : 'admin_manual_booking',
            'inquiry_id' => $this->sourceInquiryId,
            'currency' => $data['currency'] ?? 'PKR',
            'subtotal' => (string) ($data['subtotal'] ?? '0.00'),
            'discount_amount' => (string) ($data['discount_amount'] ?? '0.00'),
            'tax_rate_percent' => (string) ($data['tax_rate_percent'] ?? '0.000'),
            'tax_amount' => (string) ($data['tax_amount'] ?? '0.00'),
            'total_amount' => (string) ($data['total_amount'] ?? '0.00'),
            'captured_at_utc' => now('UTC')->toIso8601String(),
        ];

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Booking $booking */
        $booking = $this->getRecord();

        if ($this->sourceInquiryId !== null) {
            Inquiry::query()->where('id', $this->sourceInquiryId)->update([
                'booking_id' => $booking->id,
                'status' => Inquiry::STATUS_IN_PROGRESS,
            ]);
        }

        $state = $this->form->getRawState();
        if (! empty($state['generate_invoice_and_email']) && filled($booking->customer_email)) {
            /** @var User $actor */
            $actor = auth()->user();
            $result = app(BookingInvoiceDispatchService::class)->issueAndEmailForBooking($actor, $booking);
            $invNum = $result['invoice']->invoice_number;

            if ($result['emailed']) {
                Notification::make()
                    ->title("Invoice {$invNum} issued & emailed to {$booking->customer_email}")
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title("Invoice {$invNum} issued, but email failed")
                    ->body((string) $result['error'])
                    ->warning()
                    ->send();
            }
        }
    }
}
