@php
    $cur = $invoice->currency;
    $m = fn ($v) => number_format((float) $v, 2, ',', ' ').' '.$cur;
    $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',');
    $c = $invoice->company;
    $d = $invoice->department;
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $invoice->document_label }} {{ $invoice->number }}</title>
<style>
    @page { margin: 28px 34px 70px 34px; }
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 10px; color: #222; }
    .accent { color: #FF9900; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .doc-title { font-size: 22px; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; text-align: right; }
    .doc-number { text-align: right; font-size: 12px; margin-top: 4px; }
    .muted { color: #666; }
    .box { border: 1px solid #e5e5e5; border-radius: 6px; padding: 10px 12px; }
    .label { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; color: #FF9900; font-weight: bold; margin-bottom: 4px; }
    .items th { background: #222; color: #fff; padding: 7px 6px; font-size: 9px; text-transform: uppercase; text-align: left; }
    .items td { padding: 7px 6px; border-bottom: 1px solid #eee; }
    .items tr:nth-child(even) td { background: #fafafa; }
    .r { text-align: right; }
    .totals td { padding: 5px 6px; }
    .totals .grand td { background: #FF9900; color: #1a1a1a; font-weight: bold; font-size: 12px; }
    .stamp { display: inline-block; padding: 4px 10px; border: 2px solid; border-radius: 4px; font-weight: bold; font-size: 11px; text-transform: uppercase; }
    footer { position: fixed; bottom: -50px; left: 0; right: 0; border-top: 2px solid #FF9900; padding-top: 6px; font-size: 8px; color: #555; text-align: center; }
</style>
</head>
<body>
<footer>
    {{ $settings['company_name'] }} — {{ $settings['company_address'] }} — Tél. {{ $settings['company_phone'] }} — {{ $settings['company_email'] }}<br>
    @if($settings['company_rccm']) RCCM : {{ $settings['company_rccm'] }} @endif
    @if($settings['company_id_nat']) · ID NAT : {{ $settings['company_id_nat'] }} @endif
    @if($settings['company_tax_number']) · NIF : {{ $settings['company_tax_number'] }} @endif
    @if($settings['company_bank'])<br>{{ $settings['company_bank'] }} @endif
</footer>

<table class="head">
    <tr>
        <td style="width:55%">
            @if($logo)<img src="{{ $logo }}" style="height:46px">@else<strong style="font-size:18px">{{ $settings['company_name'] }}</strong>@endif
            <div class="muted" style="margin-top:6px;line-height:1.5">
                {{ $settings['company_address'] }}<br>
                Tél. {{ $settings['company_phone'] }} · {{ $settings['company_email'] }}
            </div>
        </td>
        <td>
            <div class="doc-title">{{ $invoice->document_label }}</div>
            <div class="doc-number"><strong>N° {{ $invoice->number }}</strong></div>
            <div class="doc-number muted">Date : {{ $invoice->issue_date->format('d/m/Y') }}</div>
            @if($invoice->due_date)
                <div class="doc-number muted">{{ $invoice->isProforma() ? 'Valable jusqu\'au' : 'Échéance' }} : {{ $invoice->due_date->format('d/m/Y') }}</div>
            @endif
            @if($invoice->order_number)
                <div class="doc-number muted">N° de commande : <strong style="color:#222">{{ $invoice->order_number }}</strong></div>
            @endif
            @if(! $invoice->isProforma() && $invoice->dgi_number)
                <div class="doc-number muted">Facture normalisée DGI : {{ $invoice->dgi_number }}</div>
            @endif
            <div style="text-align:right;margin-top:8px">
                @if($invoice->status === 'cancelled')
                    <span class="stamp" style="color:#c0392b">Annulée</span>
                @elseif(! $invoice->isProforma() && $invoice->payment_status === 'paid')
                    <span class="stamp" style="color:#1e8449">Payée</span>
                @elseif(! $invoice->isProforma() && $invoice->status === 'draft')
                    <span class="stamp" style="color:#888">Brouillon</span>
                @endif
            </div>
        </td>
    </tr>
</table>

<table style="margin-top:18px">
    <tr>
        <td style="width:50%;padding-right:8px;vertical-align:top">
            <div class="box">
                <div class="label">Client</div>
                <table><tr>
                    @if($companyLogo)<td style="width:46px;vertical-align:top"><img src="{{ $companyLogo }}" style="width:40px;max-height:40px"></td>@endif
                    <td style="vertical-align:top;line-height:1.5">
                        <strong style="font-size:12px">{{ $c?->name }}</strong>@if($c?->legal_form) <span class="muted">{{ $c->legal_form }}</span>@endif<br>
                        @if($d)<span style="color:#FF9900;font-weight:bold">{{ $d->name }}</span><br>@endif
                        @if($invoice->recipient_address){{ $invoice->recipient_address }}<br>@endif
                        @if($invoice->recipient_phone)Tél. {{ $invoice->recipient_phone }}<br>@endif
                        @if($invoice->recipient_email){{ $invoice->recipient_email }}@endif
                    </td>
                </tr></table>
            </div>
        </td>
        <td style="width:50%;padding-left:8px;vertical-align:top">
            <div class="box" style="line-height:1.6">
                <div class="label">Identification</div>
                RCCM : {{ $c?->rccm ?: '—' }}<br>
                ID NAT : {{ $c?->id_nat ?: '—' }}<br>
                N° impôt (NIF) : {{ $c?->tax_number ?: '—' }}
                @if($invoice->recipient_name)<br>À l'attention de : {{ $invoice->recipient_name }}@if($invoice->recipient_position) ({{ $invoice->recipient_position }})@endif @endif
            </div>
        </td>
    </tr>
</table>

@if($invoice->object)
    <p style="margin:14px 0 0"><strong>Objet :</strong> {{ $invoice->object }}</p>
@endif

<table class="items" style="margin-top:12px">
    <thead>
        <tr>
            <th style="width:4%">#</th>
            <th>Désignation</th>
            <th class="r" style="width:11%">Qté</th>
            <th style="width:10%">Unité</th>
            <th class="r" style="width:17%">Prix unitaire</th>
            <th class="r" style="width:18%">Montant</th>
        </tr>
    </thead>
    <tbody>
        @foreach($invoice->items as $i => $item)
            <tr>
                <td class="muted">{{ $i + 1 }}</td>
                <td>{{ $item->description }}</td>
                <td class="r">{{ $q($item->quantity) }}</td>
                <td>{{ $item->unit }}</td>
                <td class="r">{{ $m($item->unit_price) }}</td>
                <td class="r"><strong>{{ $m($item->total) }}</strong></td>
            </tr>
        @endforeach
    </tbody>
</table>

<table style="margin-top:12px">
    <tr>
        <td style="width:52%;vertical-align:top;padding-right:14px">
            @if($invoice->notes)<div class="label">Notes</div><div style="line-height:1.5">{!! nl2br(e($invoice->notes)) !!}</div><br>@endif
            @if($invoice->terms)<div class="label">Conditions</div><div style="line-height:1.5" class="muted">{!! nl2br(e($invoice->terms)) !!}</div>@endif
        </td>
        <td style="vertical-align:top">
            <table class="totals">
                <tr><td>Sous-total</td><td class="r">{{ $m($invoice->subtotal) }}</td></tr>
                @if((float) $invoice->discount > 0)<tr><td>Remise</td><td class="r">− {{ $m($invoice->discount) }}</td></tr>@endif
                <tr><td>TVA ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2, ',', ''), '0'), ',') }} %)</td><td class="r">{{ $m($invoice->tax_amount) }}</td></tr>
                <tr class="grand"><td>Total {{ $invoice->isProforma() ? '' : 'TTC' }}</td><td class="r">{{ $m($invoice->total) }}</td></tr>
                @if(! $invoice->isProforma() && (float) $invoice->amount_paid > 0)
                    <tr><td>Déjà payé</td><td class="r">{{ $m($invoice->amount_paid) }}</td></tr>
                    <tr><td><strong>Reste à payer</strong></td><td class="r"><strong>{{ $m($invoice->balance) }}</strong></td></tr>
                @endif
            </table>
        </td>
    </tr>
</table>

@if($stamp && $invoice->status !== 'cancelled')
<table style="margin-top:22px">
    <tr>
        <td style="width:62%"></td>
        <td style="text-align:center">
            <div class="muted" style="margin-bottom:4px">Pour {{ $settings['company_name'] }}</div>
            <img src="{{ $stamp }}" style="width:150px">
        </td>
    </tr>
</table>
@endif
</body>
</html>
