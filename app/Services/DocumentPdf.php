<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;

class DocumentPdf
{
    public function make(Invoice $invoice): \Barryvdh\DomPDF\PDF
    {
        $invoice->loadMissing(['items', 'company', 'department', 'payments']);

        $logo = public_path('images/logo-pdf.png');
        $companyLogo = $invoice->company?->logo ? storage_path('app/public/'.$invoice->company->logo) : null;

        return Pdf::loadView('pdf.document', [
            'invoice' => $invoice,
            'settings' => Setting::allCached(),
            'stamp' => \App\Support\Stamp::dataUri(),
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
            'companyLogo' => $companyLogo && is_file($companyLogo) ? 'data:'.mime_content_type($companyLogo).';base64,'.base64_encode(file_get_contents($companyLogo)) : null,
        ])->setPaper('a4');
    }

    public function filename(Invoice $invoice): string
    {
        return ($invoice->isProforma() ? 'Proforma' : 'Facture').'-'.$invoice->number.'.pdf';
    }
}
