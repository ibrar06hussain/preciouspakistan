<?php

namespace App\Modules\Finance\Mail;

use App\Modules\Finance\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, value: string}>  $summaryRows
     * @param  array{name: string, tagline: string, support_email: string, phone: string, address: string, website: string, logo_data_uri: ?string, logo_public_url: ?string}  $company
     */
    public function __construct(
        public readonly Invoice $invoice,
        public readonly string $pdfBytes,
        public readonly string $bookingKind,
        public readonly array $summaryRows,
        public readonly array $company,
    ) {}

    public function envelope(): Envelope
    {
        $invoiceNumber = $this->invoice->invoice_number ?: ('DRAFT-'.$this->invoice->id);

        return new Envelope(
            subject: "Invoice {$invoiceNumber} — {$this->bookingKind} Confirmation | {$this->company['name']}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-invoice',
            with: [
                'invoice' => $this->invoice,
                'bookingKind' => $this->bookingKind,
                'summaryRows' => $this->summaryRows,
                'company' => $this->company,
                'verificationUrl' => route('invoices.verify', ['token' => $this->invoice->verification_token]),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $filename = ($this->invoice->invoice_number ?: 'INVOICE-'.$this->invoice->id).'.pdf';

        return [
            Attachment::fromData(fn (): string => $this->pdfBytes, $filename)
                ->withMime('application/pdf'),
        ];
    }
}
