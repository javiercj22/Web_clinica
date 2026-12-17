<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo de aviso genérico (al centro o al paciente). Sólo transporta texto ya preparado:
 * nunca datos clínicos. Se envía en cola para no retrasar ni romper el formulario.
 */
class NoticeMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  array<int, string>  $lines  @param  array<string, string>  $details */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public array $lines = [],
        public array $details = [],
        public ?string $actionText = null,
        public ?string $actionUrl = null,
        public ?string $footnote = null,
    ) {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.notice');
    }
}
