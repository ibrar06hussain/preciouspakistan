<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Booking\Models\Booking;
use App\Modules\Finance\Mail\BookingInvoiceMail;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Fleet\Models\VehicleBooking;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class BookingInvoiceDispatchService
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly InvoicePdfService $pdfService,
    ) {}

    /**
     * @return array{invoice: Invoice, emailed: bool, error: ?string}
     */
    public function issueAndEmailForBooking(User $officer, Booking $booking): array
    {
        $invoice = $this->invoiceService->syncAndIssueForBooking($officer, $booking);
        $booking->loadMissing('tour');

        $kind = $booking->tour?->isTrek() ? 'Trek Booking' : 'Tour Booking';
        $summaryRows = [
            ['label' => 'Booking Reference', 'value' => $booking->booking_reference],
            ['label' => $booking->tour?->isTrek() ? 'Trek' : 'Tour Package', 'value' => $booking->tour?->title ?? 'Custom Package'],
            ['label' => 'Travel Dates', 'value' => ($booking->start_date?->format('d M Y') ?? 'TBD').' → '.($booking->end_date?->format('d M Y') ?? 'TBD')],
            ['label' => 'Travelers', 'value' => $booking->guests_count.' Guest(s)'],
            ['label' => 'Invoice Number', 'value' => (string) $invoice->invoice_number],
            ['label' => 'Status', 'value' => ucfirst(str_replace('_', ' ', (string) $booking->booking_status))],
        ];

        return $this->sendInvoiceEmail($invoice, $kind, $summaryRows);
    }

    /**
     * @return array{invoice: Invoice, emailed: bool, error: ?string}
     */
    public function issueAndEmailForVehicleBooking(User $officer, VehicleBooking $vehicleBooking): array
    {
        $invoice = $this->invoiceService->syncAndIssueForVehicleBooking($officer, $vehicleBooking);
        $vehicleBooking->loadMissing('vehicle');

        $fuelLabel = VehicleBooking::FUEL_MODES[$vehicleBooking->fuel_mode] ?? $vehicleBooking->fuel_mode;
        $summaryRows = [
            ['label' => 'Booking Reference', 'value' => $vehicleBooking->booking_reference],
            ['label' => 'Vehicle', 'value' => ($vehicleBooking->vehicle?->name ?? 'Company Vehicle').' (Driver Included)'],
            ['label' => 'Rental Dates', 'value' => ($vehicleBooking->pickup_date?->format('d M Y') ?? 'TBD').' → '.($vehicleBooking->dropoff_date?->format('d M Y') ?? 'TBD')." ({$vehicleBooking->days_count} Days)"],
            ['label' => 'Pickup City', 'value' => $vehicleBooking->pickup_city],
            ['label' => 'Fuel Plan', 'value' => $fuelLabel],
            ['label' => 'Invoice Number', 'value' => (string) $invoice->invoice_number],
            ['label' => 'Status', 'value' => VehicleBooking::STATUSES[$vehicleBooking->status] ?? ucfirst((string) $vehicleBooking->status)],
        ];

        return $this->sendInvoiceEmail($invoice, 'Vehicle Booking', $summaryRows);
    }

    /**
     * @param  array<int, array{label: string, value: string}>  $summaryRows
     * @return array{invoice: Invoice, emailed: bool, error: ?string}
     */
    private function sendInvoiceEmail(Invoice $invoice, string $bookingKind, array $summaryRows): array
    {
        if (blank($invoice->customer_email)) {
            return [
                'invoice' => $invoice,
                'emailed' => false,
                'error' => 'Customer email address is missing.',
            ];
        }

        try {
            $pdfBytes = $this->pdfService->renderPdfBytes($invoice);
            $company = InvoicePdfService::resolveCompanyProfile();

            Mail::to($invoice->customer_email)->send(
                new BookingInvoiceMail($invoice, $pdfBytes, $bookingKind, $summaryRows, $company)
            );

            return [
                'invoice' => $invoice,
                'emailed' => true,
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'invoice' => $invoice,
                'emailed' => false,
                'error' => $exception->getMessage(),
            ];
        }
    }
}
