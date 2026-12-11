@php
    $m = fn ($v) => number_format((float) $v, 2, ',', ' ').' $';
    $cur = $statement->currency;
    if ($cur !== 'USD') { $m = fn ($v) => number_format((float) $v, 2, ',', ' ').' '.$cur; }
    $c = $statement->company;
    $d = $statement->department;
    $contact = $d?->contact_name ?: $c?->contact_name;
    $contactPosition = $d?->contact_name ? $d?->contact_position : $c?->contact_position;
    $legal1 = collect([$settings['company_rccm'] ? 'RCCM : '.$settings['company_rccm'] : null, $settings['company_id_nat'] ? 'ID.NAT : '.$settings['company_id_nat'] : null])->filter()->implode(' - ');
    $legal2 = collect([$settings['company_tax_number'] ? 'NIF : '.$settings['company_tax_number'] : null, ($settings['company_vat_number'] ?? null) ? 'TVA : '.$settings['company_vat_number'] : null])->filter()->implode(' - ');
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>{{ $statement->label }}</title>
<style>
    @page { margin: 30px 40px 46px 40px; }
    * { font-family: DejaVu Serif, serif; }
    body { font-size: 10.5px; color: #1a1a1a; }
    table { width: 100%; border-collapse: collapse; }
    .letterhead { text-align: center; line-height: 1.45; }
    .letterhead .name { font-size: 21px; font-weight: bold; letter-spacing: 1.5px; }
    .letterhead .legal { font-size: 9.5px; color: #333; }
    .rule { border-top: 4px solid #1a1a1a; margin: 8px 0 0; }
    .rule-accent { border-top: 2px solid #FF9900; margin: 2px 0 14px; }
    .bank { text-align: center; font-size: 15px; font-weight: bold; letter-spacing: .5px; margin: 6px 0 10px; }
    .title { text-align: center; font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; }
    .place { text-align: center; margin: 8px 0 14px; font-size: 11px; }
    .to { width: 52%; margin-left: 48%; border-left: 3px solid #FF9900; padding: 4px 0 4px 10px; line-height: 1.5; margin-bottom: 14px; }
    .intro { font-size: 13px; margin: 0 0 10px; }
    .grid th { background: #3a3a3a; color: #fff; font-size: 9.5px; text-transform: uppercase; padding: 7px 5px; border: 1px solid #1a1a1a; text-align: center; }
    .grid td { border: 1px solid #1a1a1a; padding: 6px 5px; text-align: center; vertical-align: middle; }
    .grid .amount { background: #d9d9d9; font-weight: bold; white-space: nowrap; }
    .grid .doc { font-weight: bold; font-size: 9.5px; line-height: 1.35; }
    .grid .small { font-size: 8px; color: #555; font-weight: normal; }
    .grid .total td { font-weight: bold; font-size: 11px; background: #f2f2f2; }
    .grid .general td { font-weight: bold; font-size: 12px; background: #FF9900; color: #1a1a1a; }
    .closing { font-size: 12.5px; line-height: 1.6; margin-top: 16px; }
    .sign { font-size: 15px; margin-top: 18px; }
    footer { position: fixed; bottom: -30px; left: 0; right: 0; text-align: center; font-size: 8px; color: #777; }
</style>
</head>
<body>
<footer>{{ $statement->label }} — {{ $c?->name }} — {{ $settings['company_name'] }}</footer>

<div class="letterhead">
    <div class="name">Sté {{ mb_strtoupper($settings['company_name']) }}</div>
    @if($legal1)<div class="legal">{{ $legal1 }}</div>@endif
    @if($legal2)<div class="legal">{{ $legal2 }}</div>@endif
    <div class="legal">{{ $settings['company_address'] }} | TEL : {{ $settings['company_phone'] }}</div>
    <div class="legal">E-mail : {{ $settings['company_email'] }} | {{ mb_strtoupper($settings['company_city'] ?? 'Lubumbashi') }}-RDC</div>
</div>
<div class="rule"></div>
<div class="rule-accent"></div>

@if($settings['company_bank'])
    <div class="bank">{!! nl2br(e($settings['company_bank'])) !!}</div>
@endif

<div class="title">Factures non payées N°{{ str_pad((string) $statement->number, 3, '0', STR_PAD_LEFT) }}</div>
<div class="place">{{ $settings['company_city'] ?? 'Lubumbashi' }}, le {{ $statement->statement_date->format('d/m/Y') }}</div>

<div class="to">
    <strong>{{ $c?->name }}</strong><br>
    @if($d)Département : {{ $d->name }}<br>@endif
    @if($contact)À l'attention de : {{ $contact }}@if($contactPosition) ({{ $contactPosition }})@endif<br>@endif
    @if($d?->address ?: $c?->full_address){{ $d?->address ?: $c?->full_address }}@endif
</div>

@if($statement->intro)<p class="intro">{{ $statement->intro }}</p>@endif

<table class="grid">
    <thead>
        <tr>
            <th style="width:5%">N°</th>
            <th style="width:11%">Date</th>
            <th>Facture</th>
            <th style="width:15%">Montant</th>
            <th style="width:15%">Facture d'avance</th>
            <th style="width:13%">Commande</th>
            <th style="width:14%">État de paiement</th>
        </tr>
    </thead>
    <tbody>
        @foreach($statement->lines as $i => $line)
            <tr>
                <td><strong>{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</strong></td>
                <td>{{ \Illuminate\Support\Carbon::parse($line['date'])->format('d/m/Y') }}</td>
                <td class="doc">
                    {{ $line['is_advance'] ? 'FACTURE D\'AVANCE' : 'FACTURE' }}<br>N°{{ $line['number'] }}
                    @if(! empty($line['dgi_number']))<br><span class="small">DGI : {{ $line['dgi_number'] }}</span>@endif
                </td>
                <td class="{{ $line['is_advance'] ? '' : 'amount' }}">{{ $line['is_advance'] ? '' : $m($line['amount']) }}</td>
                <td class="{{ $line['is_advance'] ? 'amount' : '' }}">{{ $line['is_advance'] ? $m($line['amount']) : '' }}</td>
                <td><strong>{{ $line['order_number'] ?: '—' }}</strong></td>
                <td>
                    @if($line['payment_status'] === 'partial')
                        Partielle<br><span class="small">payé {{ $m($line['paid']) }} / {{ $m($line['total']) }}</span>
                    @else
                        Non payée
                    @endif
                </td>
            </tr>
        @endforeach
        <tr class="total">
            <td colspan="3" style="text-align:left">TOTAL</td>
            <td>{{ $m($statement->total_invoices) }}</td>
            <td>{{ $m($statement->total_advances) }}</td>
            <td colspan="2"></td>
        </tr>
        <tr class="general">
            <td colspan="3" style="text-align:left">TOTAL GÉNÉRAL</td>
            <td colspan="4" style="text-align:right;padding-right:12px">{{ $m($statement->total) }}</td>
        </tr>
    </tbody>
</table>

@if($statement->closing)<div class="closing">{!! nl2br(e($statement->closing)) !!}</div>@endif

<table style="margin-top:16px">
    <tr>
        <td style="vertical-align:top">
            @if($statement->signatory)<div class="sign">{{ $statement->signatory }}</div>@endif
        </td>
        <td style="width:38%;text-align:center;vertical-align:top">
            @if($stamp)<img src="{{ $stamp }}" style="width:160px">@endif
        </td>
    </tr>
</table>
</body>
</html>
