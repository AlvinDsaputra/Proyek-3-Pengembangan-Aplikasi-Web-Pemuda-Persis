<?php

namespace Modules\Kegiatan\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Kegiatan\Models\Activity;

class ActivityReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Activity $activity,
        public string $participantName
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Pengingat H-7] Kegiatan: ' . $this->activity->name,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kegiatan.reminder',
        );
    }
}