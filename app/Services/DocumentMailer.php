<?php

namespace App\Services;

use App\Mail\DocumentMail;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DocumentMailer
{
    public function __construct(protected DocumentPdf $pdf) {}

    public static function defaultMessage(Invoice $invoice): string
    {
        $contact = $invoice->recipient_name;
        $greeting = $contact ? 'Bonjour '.$contact.',' : 'Bonjour,';

        $ref = $invoice->order_number ? " (commande {$invoice->order_number})" : '';
        $body = $invoice->isProforma()
            ? "Veuillez trouver ci-joint notre facture proforma {$invoice->number}{$ref} d'un montant de {$invoice->money($invoice->total)}"
                .($invoice->due_date ? ', valable jusqu\'au '.$invoice->due_date->format('d/m/Y') : '').'.'
            : "Veuillez trouver ci-joint notre ".mb_strtolower($invoice->document_label)." {$invoice->number}{$ref} d'un montant de {$invoice->money($invoice->total)}"
                .($invoice->due_date ? ', à régler avant le '.$invoice->due_date->format('d/m/Y') : '').'.'
                .((float) $invoice->amount_paid > 0 ? "\nMontant déjà réglé : {$invoice->money($invoice->amount_paid)} — reste à payer : {$invoice->money($invoice->balance)}." : '');

        return $greeting."\n\n".$body."\n\nNous restons à votre disposition pour toute question.\n\n".Setting::get('mail_signature');
    }

    /** @throws Throwable */
    public function send(Invoice $invoice, string $to, ?string $cc, string $subject, string $message, bool $attachDgi = false): EmailLog
    {
        $ccList = collect(preg_split('/[,;\s]+/', (string) $cc))->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->values()->all();

        $attachments = [['name' => $this->pdf->filename($invoice), 'data' => $this->pdf->make($invoice)->output(), 'mime' => 'application/pdf']];
        if ($attachDgi && $invoice->dgi_file && Storage::disk('local')->exists($invoice->dgi_file)) {
            $ext = pathinfo($invoice->dgi_file, PATHINFO_EXTENSION);
            $attachments[] = [
                'name' => 'Facture-normalisee-DGI-'.($invoice->dgi_number ?: $invoice->number).'.'.$ext,
                'data' => Storage::disk('local')->get($invoice->dgi_file),
                'mime' => Storage::disk('local')->mimeType($invoice->dgi_file),
            ];
        }

        $log = EmailLog::create([
            'invoice_id' => $invoice->id,
            'company_id' => $invoice->company_id,
            'user_id' => auth()->id(),
            'document_type' => $invoice->type,
            'to' => $to,
            'cc' => $ccList ? implode(', ', $ccList) : null,
            'subject' => $subject,
            'message' => $message,
            'attachments' => array_column($attachments, 'name'),
            'status' => 'failed',
        ]);

        try {
            Mail::to($to)->cc($ccList)->send(new DocumentMail($invoice, $subject, $message, $attachments));
            $log->update(['status' => 'sent', 'sent_at' => now()]);

            if ($invoice->isProforma() && $invoice->status === 'draft') {
                $invoice->update(['status' => 'sent']);
            }
        } catch (Throwable $e) {
            $log->update(['error' => $e->getMessage()]);
            throw $e;
        }

        return $log;
    }
}
