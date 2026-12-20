<?php

namespace Modules\Kegiatan\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Modules\Kegiatan\Mail\ActivityRegistrationPromotedMail;
use Modules\Kegiatan\Models\ActivityRegistration;
use Modules\SharedCore\Services\NotificationService;

class SendRegistrationPromotedEmailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public ActivityRegistration $registration) {}

    public function handle(): void
    {
        $this->registration->loadMissing(['user', 'activity.sessions']);

        if ($this->registration->status !== 'registered' || ! $this->registration->user || ! $this->registration->activity) {
            return;
        }

        $user = $this->registration->user;
        $activity = $this->registration->activity;

        Mail::to($user->email)->send(
            new ActivityRegistrationPromotedMail($this->registration)
        );

        NotificationService::send(
            $user,
            'kegiatan.waitlist_promoted',
            "Status pendaftaran Anda pada kegiatan '{$activity->name}' berubah menjadi Terdaftar.",
            route('kegiatan.show', $activity->id, false),
            [
                'activity_id' => $activity->id,
                'registration_id' => $this->registration->id,
            ]
        );
    }
}