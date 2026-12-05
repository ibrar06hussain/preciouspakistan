<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number ?: 'DRAFT INVOICE' }} — {{ $company['name'] ?? 'Precious Pakistan' }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #16241b; margin: 0; padding: 24px; }
        .header { width: 100%; border-bottom: 3px solid #d9860c; padding-bottom: 14px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: bold; color: #284830; }
        .meta { font-size: 10px; color: #46574b; line-height: 1.45; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 16px; }
        table.items th { background: #f2f7f3; color: #284830; text-align: left; padding: 7px 8px; border-bottom: 1px solid #c0d9c6; font-size: 10px; text-transform: uppercase; }
        table.items td { padding: 7px 8px; border-bottom: 1px solid #dfe6df; }
        .right { text-align: right; }
        .totals { width: 45%; margin-left: auto; margin-top: 14px; border-collapse: collapse; }
        .totals td { padding: 4px 6px; }
        .totals tr.grand td { border-top: 2px solid #284830; color: #284830; font-weight: bold; font-size: 13px; padding-top: 8px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; background: #fffaf0; color: #924e11; border: 1px solid #d9860c; }
        .footer { margin-top: 24px; border-top: 2px solid #284830; padding-top: 12px; font-size: 10px; color: #46574b; }
    </style>
</head>
<body>
    @php
        $company = $company ?? \App\Modules\Finance\Services\InvoicePdfService::resolveCompanyProfile();
    @endphp
    <table class="header">
        <tr>
            <td style="vertical-align: top;">
                @if (! empty($company['logo_data_uri']))
                    <img src="{{ $company['logo_data_uri'] }}" alt="{{ $company['name'] }}" style="max-height: 46px; max-width: 170px; margin-bottom: 6px;">
                @else
                    <div class="brand">{{ $company['name'] }}</div>
                @endif
                <div class="meta">{{ $company['tagline'] }}</div>
                <div class="meta">{{ $company['address'] }}</div>
                <div class="meta">{{ $company['support_email'] }} &bull; {{ $company['phone'] }}</div>
            </td>
            <td class="right" style="vertical-align: top;">
                <div style="font-size: 16px; font-weight: bold; color: #284830;">{{ strtoupper($invoice->invoice_type) }} INVOICE</div>
                <div style="font-size: 12px; font-weight: bold; color: #d9860c;">{{ $invoice->invoice_number ?: 'DRAFT (UNISSUED)' }}</div>
                <div class="meta" style="margin-top: 4px;">Status: <span class="badge">{{ strtoupper($invoice->status) }}</span></div>
                @if($invoice->issued_at)
                    <div class="meta" style="margin-top: 4px;">Issued: {{ \App\Shared\Support\DisplayTimezone::format($invoice->issued_at) }}</div>
                @endif
                @if($invoice->due_date)
                    <div class="meta">Due Date: {{ $invoice->due_date->format('d M Y') }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table style="width: 100%; margin-bottom: 14px;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div style="font-weight: bold; margin-bottom: 4px; color: #284830;">Billed To</div>
                <div><strong>{{ $invoice->customer_name }}</strong></div>
                <div class="meta">{{ $invoice->customer_email }}</div>
                @if($invoice->customer_phone)<div class="meta">{{ $invoice->customer_phone }}</div>@endif
                @if($invoice->customer_address)<div class="meta">{{ $invoice->customer_address }}</div>@endif
            </td>
            <td style="width: 45%; vertical-align: top;" class="right">
                @if($invoice->booking)
                    <div><strong>Booking Ref:</strong> {{ $invoice->booking->booking_reference }}</div>
                    <div class="meta">{{ $invoice->booking->tour?->isTrek() ? 'Trek' : 'Tour' }}: {{ $invoice->booking->tour?->title ?? 'Custom Booking' }}</div>
                    @if($invoice->booking->start_date)
                        <div class="meta">Dates: {{ $invoice->booking->start_date->format('d M Y') }} &rarr; {{ $invoice->booking->end_date?->format('d M Y') }}</div>
                    @endif
                @elseif($invoice->vehicleBooking)
                    <div><strong>Booking Ref:</strong> {{ $invoice->vehicleBooking->booking_reference }}</div>
                    <div class="meta">Vehicle: {{ $invoice->vehicleBooking->vehicle?->name }}</div>
                    <div class="meta">Dates: {{ $invoice->vehicleBooking->pickup_date?->format('d M Y') }} &rarr; {{ $invoice->vehicleBooking->dropoff_date?->format('d M Y') }} ({{ $invoice->vehicleBooking->days_count }} Days)</div>
                @endif
                <div><strong>Currency:</strong> {{ $invoice->currency }}</div>
                @if($invoice->fx_rate_used)
                    <div class="meta">FX Snapshot: 1 USD = {{ $invoice->fx_rate_used }} PKR ({{ $invoice->fx_source }})</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Description</th>
                <th class="right">Qty / Unit</th>
                <th class="right">Unit Price</th>
                <th class="right">Amount ({{ $invoice->currency }})</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
                <tr>
                    <td>{{ $item->label }}</td>
                    <td class="right">{{ $item->quantity }} {{ $item->charge_unit }}</td>
                    <td class="right">{{ $item->is_included ? 'INCLUDED' : number_format((float) $item->unit_price, 2) }}</td>
                    <td class="right">{{ $item->is_included ? 'INCLUDED (0.00)' : number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="right">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
        @if((float) $invoice->discount_total > 0)
            <tr><td>Discount</td><td class="right">-{{ $invoice->currency }} {{ number_format((float) $invoice->discount_total, 2) }}</td></tr>
        @endif
        @if((float) $invoice->tax_total > 0)
            <tr><td>Tax ({{ $invoice->tax_rate_percent }}%)</td><td class="right">{{ $invoice->currency }} {{ number_format((float) $invoice->tax_total, 2) }}</td></tr>
        @endif
        @if((float) $invoice->credit_note_total > 0)
            <tr><td>Credit Notes</td><td class="right">-{{ $invoice->currency }} {{ number_format((float) $invoice->credit_note_total, 2) }}</td></tr>
        @endif
        <tr><td>Amount Paid</td><td class="right">{{ $invoice->currency }} {{ number_format((float) $invoice->amount_paid, 2) }}</td></tr>
        <tr class="grand"><td>Balance Due</td><td class="right">{{ $invoice->currency }} {{ number_format((float) $invoice->balance_due, 2) }}</td></tr>
    </table>

    <table class="footer" style="width: 100%;">
        <tr>
            <td style="width: 72%; vertical-align: top;">
                <div><strong style="color: #284830;">Payment Instructions</strong></div>
                <div>{{ $invoice->payment_instructions }}</div>
                <div style="margin-top: 8px; color: #284830; font-weight: bold;">{{ $company['name'] }}</div>
                <div>{{ $company['address'] }} &bull; {{ $company['phone'] }} &bull; {{ $company['support_email'] }} &bull; {{ $company['website'] }}</div>
            </td>
            <td style="width: 28%; text-align: right; vertical-align: top;">
                <img src="{{ $qrDataUri }}" alt="Invoice QR Verification" style="width: 84px; height: 84px;">
                <div style="font-size: 9px; margin-top: 4px;">Scan to Verify Authenticity</div>
            </td>
        </tr>
    </table>
</body>
</html>
