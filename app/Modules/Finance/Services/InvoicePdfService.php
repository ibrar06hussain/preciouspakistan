<?php

namespace App\Modules\Finance\Services;

use App\Modules\Cms\Services\SiteSettingsService;
use App\Modules\Finance\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Response;

final class InvoicePdfService
{
    public function renderPdfBytes(Invoice $invoice): string
    {
        $invoice->loadMissing(['items', 'payments', 'creditNotes', 'booking.tour', 'vehicleBooking.vehicle']);

        $verificationUrl = route('invoices.verify', ['token' => $invoice->verification_token]);
        $qrOptions = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'scale' => 4,
            'quietzoneSize' => 1,
        ]);
        $qrDataUri = (new QRCode($qrOptions))->render($verificationUrl);

        $company = self::resolveCompanyProfile();

        $pdf = Pdf::loadView('finance.invoice-pdf', [
            'invoice' => $invoice,
            'verificationUrl' => $verificationUrl,
            'qrDataUri' => $qrDataUri,
            'company' => $company,
        ])->setPaper('a4');

        return $pdf->output();
    }

    public function downloadResponse(Invoice $invoice): Response
    {
        $filename = ($invoice->invoice_number ?: 'DRAFT-INV-'.$invoice->id).'.pdf';

        return response($this->renderPdfBytes($invoice), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    /**
     * @return array{name: string, tagline: string, support_email: string, phone: string, address: string, website: string, logo_data_uri: ?string, logo_public_url: ?string}
     */
    public static function resolveCompanyProfile(): array
    {
        $site = [];
        try {
            $site = app(SiteSettingsService::class)->allPublic();
        } catch (\Throwable) {
            $site = [];
        }

        $rawLogo = is_string($site['brand_logo_url'] ?? null) ? trim($site['brand_logo_url']) : '';
        $logoDataUri = null;
        $logoPublicUrl = null;

        if ($rawLogo !== '') {
            if (str_starts_with($rawLogo, 'http://') || str_starts_with($rawLogo, 'https://')) {
                $logoPublicUrl = $rawLogo;
            } else {
                $rel = ltrim(preg_replace('#^/?storage/(?:uploads/)?#', '', $rawLogo) ?? $rawLogo, '/');
                $candidates = [
                    storage_path('app/public/uploads/'.$rel),
                    storage_path('app/public/'.$rel),
                    public_path($rel),
                ];
                foreach ($candidates as $path) {
                    if (is_file($path)) {
                        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpeg');
                        $mime = match ($ext) {
                            'png' => 'image/png',
                            'svg' => 'image/svg+xml',
                            'webp' => 'image/webp',
                            default => 'image/jpeg',
                        };
                        $bytes = @file_get_contents($path);
                        if ($bytes !== false) {
                            $logoDataUri = 'data:'.$mime.';base64,'.base64_encode($bytes);
                            break;
                        }
                    }
                }
                $logoPublicUrl = url('/storage/uploads/'.$rel);
            }
        }

        return [
            'name' => (string) ($site['site_name'] ?? config('precious.fallback_brand.name', 'Precious Pakistan')),
            'tagline' => (string) ($site['site_tagline'] ?? 'Discover Beyond Limits!'),
            'support_email' => (string) ($site['support_email'] ?? 'info@preciouspakistan.com'),
            'phone' => (string) ($site['support_phone'] ?? '+92 334 5699957 | +92 355 4378261'),
            'address' => (string) ($site['company_address'] ?? 'Islamabad & Gilgit-Baltistan, Pakistan'),
            'website' => (string) ($site['official_website'] ?? 'https://www.preciouspakistan.com'),
            'logo_data_uri' => $logoDataUri,
            'logo_public_url' => $logoPublicUrl,
        ];
    }
}
