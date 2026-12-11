<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\Statement;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class StatementMail extends Mailable
{
    public function __construct(
        public Statement $statement,
        public string $mailSubject,
        public string $body,
        public array $files = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject, replyTo: [Setting::get('company_email')]);
    }

    public function content(): Content
    {
        return new Content(view: 'mail.statement', with: ['settings' => Setting::allCached()]);
    }

    public function attachments(): array
    {
        return array_map(fn ($f) => Attachment::fromData(fn () => $f['data'], $f['name'])->withMime($f['mime']), $this->files);
    }
}
