<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Statement;
use Barryvdh\DomPDF\Facade\Pdf;

class StatementPdf
{
    public function make(Statement $statement): \Barryvdh\DomPDF\PDF
    {
        $statement->loadMissing(['company', 'department']);

        return Pdf::loadView('pdf.statement', [
            'statement' => $statement,
            'settings' => Setting::allCached(),
            'stamp' => \App\Support\Stamp::dataUri(),
        ])->setPaper('a4');
    }

    public function filename(Statement $statement): string
    {
        return 'Factures-non-payees-N'.str_pad((string) $statement->number, 3, '0', STR_PAD_LEFT).'-'
            .\Illuminate\Support\Str::slug($statement->company?->name ?? 'client').'.pdf';
    }
}
