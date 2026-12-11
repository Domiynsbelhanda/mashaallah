<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/** Cachet de l'entreprise (fichier privé configuré dans Paramètres), prêt pour DomPDF. */
class Stamp
{
    public static function dataUri(): ?string
    {
        $path = Setting::get('company_stamp');
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return 'data:'.Storage::disk('local')->mimeType($path).';base64,'.base64_encode(Storage::disk('local')->get($path));
    }
}
