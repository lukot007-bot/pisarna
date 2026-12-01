<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvoiceMail extends Mailable
{
    use Queueable;

    /**
     * @param  array<string,string>  $files  pot v zasebni shrambi => ime priloge
     */
    public function __construct(
        public string $subjectLine,
        public string $body,
        public array $files,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.invoice-text');
    }

    public function attachments(): array
    {
        return collect($this->files)
            ->map(fn (string $name, string $path) => Attachment::fromStorageDisk('local', $path)->as($name)->withMime('application/pdf'))
            ->values()
            ->all();
    }
}
