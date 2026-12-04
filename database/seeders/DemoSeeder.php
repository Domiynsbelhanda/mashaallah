<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\Product;
use Illuminate\Database\Seeder;

/** Entreprise de test (e-mail : DEMO_COMPANY_EMAIL) + une proforma et une facture d'exemple. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::firstOrCreate(['name' => 'Lualaba Mining & Construction SARL'], [
            'legal_form' => 'SARL',
            'sector' => 'Mines et BTP',
            'rccm' => 'CD/LSH/RCCM/23-B-01234',
            'id_nat' => '05-H4901-N12345K',
            'tax_number' => 'A2312345B',
            'address' => '12, avenue Kasa-Vubu, Quartier Industriel',
            'city' => 'Kolwezi',
            'province' => 'Lualaba',
            'country' => 'RD Congo',
            'phone' => '+243 990 000 001',
            'email' => env('DEMO_COMPANY_EMAIL', 'domiyns@gmail.com'),
            'contact_name' => 'Jean-Pierre Kabila Mwamba',
            'contact_position' => 'Responsable achats',
            'contact_phone' => '+243 990 000 002',
            'contact_email' => env('DEMO_COMPANY_EMAIL', 'domiyns@gmail.com'),
            'payment_terms_days' => 30,
        ]);

        if ($company->documents()->exists()) {
            return;
        }

        $products = Product::query()->whereIn('reference', ['MB-0012', 'MB-0013', 'MB-0015', 'MB-0016'])->get();

        $proforma = Invoice::create([
            'type' => Invoice::TYPE_PROFORMA, 'company_id' => $company->id, 'issue_date' => now(), 'due_date' => now()->addDays(15),
            'status' => 'draft', 'currency' => 'USD', 'object' => 'Fourniture de matériaux et EPI — chantier Kolwezi', 'tax_rate' => 16,
        ]);
        foreach ($products as $i => $p) {
            $proforma->items()->create(['product_id' => $p->id, 'description' => $p->name, 'unit' => $p->unit,
                'quantity' => [50, 20, 10, 25][$i] ?? 1, 'unit_price' => $p->max_price, 'sort' => $i]);
        }
        $proforma->recalculate();

        $invoice = $proforma->convertToInvoice();
        $invoice->issue();
        $invoice->payments()->create(['amount' => round($invoice->total / 2, 2), 'paid_at' => now(), 'method' => 'bank', 'reference' => 'VIR-0001']);
    }
}
