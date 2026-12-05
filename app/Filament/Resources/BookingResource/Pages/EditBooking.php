<?php

namespace App\Filament\Resources\BookingResource\Pages;

use App\Filament\Resources\BookingResource;
use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\BookingInvoiceDispatchService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditBooking extends EditRecord
{
    protected static string $resource = BookingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download_invoice_pdf')
                ->label('Download Latest Invoice PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => $this->latestActiveInvoice() !== null)
                ->url(fn (): string => route('invoices.pdf', ['invoice' => $this->latestActiveInvoice()->id]))
                ->openUrlInNewTab(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['package_tier'] = filled($data['package_tier'] ?? null) ? $data['package_tier'] : null;
        $existingSnapshot = is_array($this->getRecord()->pricing_snapshot) ? $this->getRecord()->pricing_snapshot : [];
        $data['pricing_snapshot'] = array_merge($existingSnapshot, [
            'last_admin_edit' => [
                'currency' => $data['currency'] ?? $this->getRecord()->currency,
                'subtotal' => (string) ($data['subtotal'] ?? $this->getRecord()->subtotal),
                'discount_amount' => (string) ($data['discount_amount'] ?? $this->getRecord()->discount_amount),
                'tax_rate_percent' => (string) ($data['tax_rate_percent'] ?? $this->getRecord()->tax_rate_percent),
                'tax_amount' => (string) ($data['tax_amount'] ?? $this->getRecord()->tax_amount),
                'total_amount' => (string) ($data['total_amount'] ?? $this->getRecord()->total_amount),
                'edited_at_utc' => now('UTC')->toIso8601String(),
            ],
        ]);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Booking $booking */
        $booking = $this->getRecord();
        $state = $this->form->getRawState();

        if (! empty($state['generate_invoice_and_email']) && filled($booking->customer_email)) {
            /** @var User $actor */
            $actor = auth()->user();
            $result = app(BookingInvoiceDispatchService::class)->issueAndEmailForBooking($actor, $booking);
            $invNum = $result['invoice']->invoice_number;

            if ($result['emailed']) {
                Notification::make()
                    ->title("Invoice {$invNum} generated & emailed to {$booking->customer_email}")
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title("Invoice {$invNum} generated, but email delivery failed")
                    ->body((string) $result['error'])
                    ->warning()
                    ->send();
            }
        }
    }

    private function latestActiveInvoice(): ?Invoice
    {
        /** @var Booking $booking */
        $booking = $this->getRecord();

        return $booking->invoices()->where('status', '!=', Invoice::STATUS_VOID)->first();
    }
}
