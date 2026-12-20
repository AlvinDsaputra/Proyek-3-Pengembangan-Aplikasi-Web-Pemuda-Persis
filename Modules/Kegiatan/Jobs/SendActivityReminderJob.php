<?php

namespace Modules\Kegiatan\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Modules\Kegiatan\Mail\ActivityReminderMail;
use Modules\Kegiatan\Models\Activity;
use Modules\SharedCore\Services\NotificationService;

class SendActivityReminderJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Activity $activity,
        public User $participant
    ) {}

    public function handle(): void
    {
        $this->activity->loadMissing('sessions');
        $firstSession = $this->activity->sessions->first();
        $scheduleText = $firstSession
            ? $firstSession->startsAt()->format('d M Y H:i')
            : $this->activity->start_datetime->format('d M Y H:i');

        Mail::to($this->participant->email)->send(
            new ActivityReminderMail($this->activity, $this->participant->name)
        );

        NotificationService::send(
            $this->participant,
            'kegiatan.reminder_h7',
            "Pengingat H-7: Sesi pertama kegiatan '{$this->activity->name}' akan dilaksanakan pada {$scheduleText} WIB.",
            route('kegiatan.show', $this->activity->id, false),
            ['activity_id' => $this->activity->id]
        );
    }
}