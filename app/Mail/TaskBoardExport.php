<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TaskBoardExport extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $pdf,
        public string $filename,
        public string $summary,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tasks export',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.task-board-export',
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->pdf, $this->filename)
                ->withMime('application/pdf'),
        ];
    }
}
