<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'company_name' => 'MashaAllah Business SARLU',
        'company_slogan' => 'Quincaillerie · Outils · Matériaux · Sous-traitance',
        'company_address' => 'Av. Kapenda (entre Des Usines et Moero), à côté du CDI, Lubumbashi, RD Congo',
        'company_phone' => '+243 995 893 713',
        'company_email' => 'info@mashaallahbusinesssarlu.com',
        'company_website' => 'mashaallahbusinesssarlu.com',
        'company_rccm' => '',
        'company_id_nat' => '',
        'company_tax_number' => '',
        'company_vat_number' => '',
        'company_bank' => '',
        'company_city' => 'Lubumbashi',
        'company_stamp' => '',
        'statement_last_number' => '0',
        'statement_signatory' => '',
        'statement_intro' => 'Sauf omission de notre part, les factures ci-dessous ne sont pas encore payées :',
        'statement_closing' => "Nous vous saurions gré de bien vouloir vérifier auprès de vos services l'état de paiement et d'accélérer l'apurement de ces factures, car cet impayé bloque notre trésorerie.\n\nEn attendant, nous vous prions d'agréer nos salutations cordiales.",
        'default_currency' => 'USD',
        'default_tax_rate' => '16',
        'invoice_due_days' => '30',
        'proforma_valid_days' => '15',
        'invoice_terms' => 'Paiement à réception de la facture. Merci pour votre confiance.',
        'proforma_terms' => 'Proforma valable 15 jours. Prix sous réserve de disponibilité du stock.',
        'mail_signature' => "Cordialement,\nL'équipe MashaAllah Business SARLU",
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function allCached(): array
    {
        return Cache::rememberForever('settings.all', fn () => array_merge(
            self::DEFAULTS,
            array_filter(static::query()->pluck('value', 'key')->all(), fn ($v) => $v !== null && $v !== ''),
        ));
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings.all');
    }
}
