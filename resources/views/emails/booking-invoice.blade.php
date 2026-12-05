<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} — {{ $company['name'] }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f3;font-family:Arial,Helvetica,sans-serif;color:#16241b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f3;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellspacing="0" cellpadding="0" style="max-width:620px;width:100%;background-color:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #dfe6df;">
                    {{-- Header with Brand Logo --}}
                    <tr>
                        <td style="background-color:#284830;border-bottom:4px solid #d9860c;padding:22px 28px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="vertical-align:middle;">
                                        @if (! empty($company['logo_public_url']) || ! empty($company['logo_data_uri']))
                                            <span style="display:inline-block;background-color:#ffffff;padding:6px 12px;border-radius:8px;">
                                                <img src="{{ $company['logo_public_url'] ?: $company['logo_data_uri'] }}" alt="{{ $company['name'] }} Logo" style="max-height:42px;max-width:170px;display:block;">
                                            </span>
                                        @else
                                            <span style="font-size:20px;font-weight:bold;color:#ffffff;">{{ $company['name'] }}</span>
                                        @endif
                                    </td>
                                    <td align="right" style="vertical-align:middle;color:#fef0c7;">
                                        <div style="font-size:11px;font-weight:bold;letter-spacing:1.2px;text-transform:uppercase;color:#f7b529;">{{ strtoupper($bookingKind) }}</div>
                                        <div style="font-size:16px;font-weight:bold;color:#ffffff;margin-top:3px;">{{ $invoice->invoice_number }}</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body Content --}}
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.5;color:#16241b;">
                                Dear <strong>{{ $invoice->customer_name }}</strong>,
                            </p>
                            <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#46574b;">
                                Thank you for choosing <strong>{{ $company['name'] }}</strong>. Your {{ strtolower($bookingKind) }} details have been updated and your official invoice (<strong>{{ $invoice->invoice_number }}</strong>) is attached to this email as a PDF.
                            </p>

                            {{-- Summary Table --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;border:1px solid #dfe6df;border-radius:8px;margin-bottom:22px;">
                                <tr>
                                    <td colspan="2" style="background-color:#f2f7f3;padding:10px 14px;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:0.8px;color:#284830;border-bottom:1px solid #c0d9c6;">
                                        Booking &amp; Invoice Summary
                                    </td>
                                </tr>
                                @foreach ($summaryRows as $row)
                                    <tr>
                                        <td style="padding:9px 14px;font-size:13px;color:#46574b;border-bottom:1px solid #eef2ee;width:42%;">{{ $row['label'] }}</td>
                                        <td style="padding:9px 14px;font-size:13px;font-weight:bold;color:#16241b;border-bottom:1px solid #eef2ee;">{{ $row['value'] }}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td style="padding:11px 14px;font-size:14px;font-weight:bold;color:#284830;background-color:#fffaf0;">Total Amount</td>
                                    <td style="padding:11px 14px;font-size:15px;font-weight:bold;color:#d9860c;background-color:#fffaf0;">
                                        {{ $invoice->currency }} {{ number_format((float) $invoice->total_amount, 2) }}
                                    </td>
                                </tr>
                            </table>

                            @if (filled($invoice->payment_instructions))
                                <div style="background-color:#f9faf7;border-left:4px solid #d9860c;padding:12px 16px;margin-bottom:22px;font-size:13px;line-height:1.55;color:#314036;">
                                    <strong style="color:#284830;">Payment Instructions:</strong><br>
                                    {{ $invoice->payment_instructions }}
                                </div>
                            @endif

                            {{-- CTA --}}
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin:0 0 8px;">
                                <tr>
                                    <td style="border-radius:8px;background-color:#d9860c;">
                                        <a href="{{ $verificationUrl }}" target="_blank" style="display:inline-block;padding:12px 22px;font-size:14px;font-weight:bold;color:#ffffff;text-decoration:none;">
                                            Verify &amp; View Invoice Online &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer with Company Logo & Address Details --}}
                    <tr>
                        <td style="background-color:#112115;border-top:3px solid #d9860c;padding:22px 28px;color:#dfe6df;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="vertical-align:top;">
                                        @if (! empty($company['logo_public_url']) || ! empty($company['logo_data_uri']))
                                            <span style="display:inline-block;background-color:#ffffff;padding:5px 10px;border-radius:6px;margin-bottom:10px;">
                                                <img src="{{ $company['logo_public_url'] ?: $company['logo_data_uri'] }}" alt="{{ $company['name'] }} Logo" style="max-height:32px;max-width:140px;display:block;">
                                            </span>
                                        @endif
                                        <div style="font-size:14px;font-weight:bold;color:#ffffff;margin-bottom:4px;">{{ $company['name'] }}</div>
                                        <div style="font-size:12px;line-height:1.55;color:#c0d9c6;">
                                            <strong>Office Address:</strong> {{ $company['address'] }}<br>
                                            <strong>Phone / WhatsApp:</strong> {{ $company['phone'] }}<br>
                                            <strong>Email:</strong> <a href="mailto:{{ $company['support_email'] }}" style="color:#fbca4d;text-decoration:none;">{{ $company['support_email'] }}</a><br>
                                            <strong>Website:</strong> <a href="{{ $company['website'] }}" style="color:#fbca4d;text-decoration:none;">{{ $company['website'] }}</a>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
