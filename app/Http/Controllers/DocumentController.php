<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Statement;
use App\Services\DocumentPdf;
use App\Services\StatementPdf;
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

    public function statement(Statement $statement, StatementPdf $pdf)
    {
        abort_unless($statement->company && auth()->user()?->can('view', $statement->company), 403);

        return $pdf->make($statement)->stream($pdf->filename($statement));
    }
}
