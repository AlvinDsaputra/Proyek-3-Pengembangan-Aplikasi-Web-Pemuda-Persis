<?php

namespace Modules\Kegiatan\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Kegiatan\Models\ActivityRegistration;

class ActivityRegistrationPromotedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ActivityRegistration $registration) {}

    public function envelope(): Envelope
    {
        $activityName = $this->registration->activity?->name ?? 'Kegiatan';

        return new Envelope(
            subject: '[Terdaftar] Kursi Tersedia — '.$activityName,
        );
    }

    public function content(): Content
    {
        $activity = $this->registration->activity;
        $firstSession = $activity?->relationLoaded('sessions')
            ? $activity->sessions->first()
            : $activity?->sessions()->first();

        return new Content(
            view: 'emails.kegiatan.promoted',
            with: [
                'activity' => $activity,
                'firstSession' => $firstSession,
                'participantName' => $this->registration->name,
            ],
        );
    }
}