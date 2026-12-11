<?php

namespace App\Services;

use App\Mail\StatementMail;
use App\Models\EmailLog;
use App\Models\Setting;
use App\Models\Statement;
use Illuminate\Support\Facades\Mail;
use Throwable;

class StatementMailer
{
    public function __construct(protected StatementPdf $pdf) {}

    public static function recipient(Statement $s): ?string
    {
        return $s->department?->email ?: $s->company?->recipient_email;
    }

    public static function cc(Statement $s): ?string
    {
        if ($s->department?->cc_emails) {
            return $s->department->cc_emails;
        }
        $contact = $s->company?->contact_email;

        return $contact && $contact !== static::recipient($s) ? $contact : null;
    }

    public static function defaultMessage(Statement $s): string
    {
        $contact = $s->department?->contact_name ?: $s->company?->contact_name;
        $count = count($s->lines);

        return ($contact ? 'Bonjour '.$contact.',' : 'Bonjour,')."\n\n"
            ."Sauf omission de notre part, {$count} facture".($count > 1 ? 's' : '').' '.($count > 1 ? 'restent' : 'reste')." à ce jour impayée".($count > 1 ? 's' : '')
            ." pour un montant total de {$s->money($s->total)}. Vous trouverez le détail dans le relevé ci-joint ({$s->label}).\n\n"
            ."Nous vous saurions gré de bien vouloir vérifier l'état de paiement auprès de vos services et d'accélérer l'apurement de ces factures.\n\n"
            .Setting::get('mail_signature');
    }

    /** @throws Throwable */
    public function send(Statement $statement, string $to, ?string $cc, string $subject, string $message): EmailLog
    {
        $ccList = collect(preg_split('/[,;\s]+/', (string) $cc))->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->values()->all();
        $attachment = ['name' => $this->pdf->filename($statement), 'data' => $this->pdf->make($statement)->output(), 'mime' => 'application/pdf'];

        $log = EmailLog::create([
            'statement_id' => $statement->id,
            'company_id' => $statement->company_id,
            'user_id' => auth()->id(),
            'document_type' => 'statement',
            'to' => $to,
            'cc' => $ccList ? implode(', ', $ccList) : null,
            'subject' => $subject,
            'message' => $message,
            'attachments' => [$attachment['name']],
            'status' => 'failed',
        ]);

        try {
            Mail::to($to)->cc($ccList)->send(new StatementMail($statement, $subject, $message, [$attachment]));
            $log->update(['status' => 'sent', 'sent_at' => now()]);
        } catch (Throwable $e) {
            $log->update(['error' => $e->getMessage()]);
            throw $e;
        }

        return $log;
    }
}
