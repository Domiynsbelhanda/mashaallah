@php
    $record = $getRecord();
    $record->loadMissing('items.product');
@endphp
<div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:.875rem;min-width:520px">
        <thead>
            <tr style="text-align:left;border-bottom:1px solid rgba(128,128,128,.25)">
                <th style="padding:.5rem">Désignation</th>
                <th style="padding:.5rem;text-align:right">Qté</th>
                <th style="padding:.5rem;text-align:right">Prix unitaire</th>
                <th style="padding:.5rem;text-align:right">Montant</th>
            </tr>
        </thead>
        <tbody>
            @foreach($record->items as $item)
                <tr style="border-bottom:1px solid rgba(128,128,128,.12)">
                    <td style="padding:.5rem">
                        <div style="font-weight:600">{{ $item->description }}</div>
                        @if($item->product)<div style="opacity:.6;font-size:.75rem">{{ $item->product->reference }}</div>@endif
                    </td>
                    <td style="padding:.5rem;text-align:right;white-space:nowrap">{{ rtrim(rtrim(number_format((float) $item->quantity, 2, ',', ' '), '0'), ',') }} {{ $item->unit }}</td>
                    <td style="padding:.5rem;text-align:right;white-space:nowrap">{{ $record->money($item->unit_price) }}</td>
                    <td style="padding:.5rem;text-align:right;white-space:nowrap;font-weight:600">{{ $record->money($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="3" style="padding:.35rem .5rem;text-align:right">Sous-total</td><td style="padding:.35rem .5rem;text-align:right">{{ $record->money($record->subtotal) }}</td></tr>
            @if((float) $record->discount > 0)
                <tr><td colspan="3" style="padding:.35rem .5rem;text-align:right">Remise</td><td style="padding:.35rem .5rem;text-align:right">− {{ $record->money($record->discount) }}</td></tr>
            @endif
            <tr><td colspan="3" style="padding:.35rem .5rem;text-align:right">TVA {{ (float) $record->tax_rate }} %</td><td style="padding:.35rem .5rem;text-align:right">{{ $record->money($record->tax_amount) }}</td></tr>
            <tr><td colspan="3" style="padding:.5rem;text-align:right;font-weight:700">Total</td><td style="padding:.5rem;text-align:right;font-weight:700;font-size:1.05rem;color:#d97706">{{ $record->money($record->total) }}</td></tr>
        </tfoot>
    </table>
</div>
