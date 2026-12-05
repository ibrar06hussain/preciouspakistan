<?php

namespace App\Filament\Resources\VehicleBookingResource\Pages;

use App\Filament\Resources\VehicleBookingResource;
use App\Models\User;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Services\BookingInvoiceDispatchService;
use App\Modules\Fleet\Models\VehicleBooking;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditVehicleBooking extends EditRecord
{
    protected static string $resource = VehicleBookingResource::class;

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

    protected function afterSave(): void
    {
        /** @var VehicleBooking $vehicleBooking */
        $vehicleBooking = $this->getRecord();
        $state = $this->form->getRawState();

        if (! empty($state['generate_invoice_and_email']) && filled($vehicleBooking->customer_email)) {
            /** @var User $actor */
            $actor = auth()->user();
            $result = app(BookingInvoiceDispatchService::class)->issueAndEmailForVehicleBooking($actor, $vehicleBooking);
            $invNum = $result['invoice']->invoice_number;

            if ($result['emailed']) {
                Notification::make()
                    ->title("Invoice {$invNum} generated & emailed to {$vehicleBooking->customer_email}")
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
        /** @var VehicleBooking $vehicleBooking */
        $vehicleBooking = $this->getRecord();

        return $vehicleBooking->invoices()->where('status', '!=', Invoice::STATUS_VOID)->first();
    }
}
