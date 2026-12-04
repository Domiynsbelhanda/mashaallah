<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;background:#f4f4f5;font-family:Arial,Helvetica,sans-serif;color:#222">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f5;padding:24px 12px">
    <tr><td align="center">
        <table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:10px;overflow:hidden">
            <tr><td style="background:#1a1a1a;padding:20px 28px;border-bottom:4px solid #FF9900">
                <img src="{{ asset('images/footer-logo.png').'?v=3' }}" alt="{{ $settings['company_name'] }}" height="48" style="display:block;height:48px">
            </td></tr>
            <tr><td style="padding:28px;font-size:15px;line-height:1.6">
                {!! nl2br(e($body)) !!}
            </td></tr>
            <tr><td style="padding:0 28px 28px">
                <table width="100%" cellpadding="0" cellspacing="0" style="background:#FFF7EB;border-left:4px solid #FF9900;border-radius:6px">
                    <tr><td style="padding:14px 16px;font-size:14px">
                        <strong>{{ $invoice->document_label }} {{ $invoice->number }}</strong><br>
                        Montant : <strong>{{ $invoice->money($invoice->total) }}</strong>
                        @if($invoice->due_date)<br>{{ $invoice->isProforma() ? 'Valable jusqu\'au' : 'Échéance' }} : {{ $invoice->due_date->format('d/m/Y') }}@endif
                    </td></tr>
                </table>
            </td></tr>
            <tr><td style="background:#fafafa;padding:16px 28px;font-size:12px;color:#777;line-height:1.5">
                {{ $settings['company_name'] }} · {{ $settings['company_address'] }}<br>
                {{ $settings['company_phone'] }} · {{ $settings['company_email'] }}
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
