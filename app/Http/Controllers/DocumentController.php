<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\DocumentPdf;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function pdf(Invoice $invoice, DocumentPdf $pdf)
    {
        abort_unless(auth()->user()?->can('view', $invoice), 403);

        return $pdf->make($invoice)->stream($pdf->filename($invoice));
    }

    public function dgi(Invoice $invoice)
    {
        abort_unless(auth()->user()?->can('view', $invoice), 403);
        abort_unless($invoice->dgi_file && Storage::disk('local')->exists($invoice->dgi_file), 404);

        return Storage::disk('local')->response($invoice->dgi_file);
    }
}
