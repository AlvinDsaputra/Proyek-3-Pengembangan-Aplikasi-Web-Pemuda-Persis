<?php

namespace Modules\Kegiatan\Jobs;

use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Modules\Kegiatan\Mail\ActivityChangedMail;
use Modules\Kegiatan\Models\Activity;
use Modules\SharedCore\Services\NotificationService;

class SendActivityChangedEmailJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     */
    public function __construct(
        public Activity $activity,
        public User $participant,
        public string $changeType,
        public array $changes = [],
    ) {}

    public function handle(): void
    {
        $this->activity->loadMissing('sessions');

        Mail::to($this->participant->email)->send(
            new ActivityChangedMail(
                $this->activity,
                $this->participant->name,
                $this->changeType,
                $this->changes,
            )
        );

        $isCancelled = $this->changeType === 'cancelled';

        NotificationService::send(
            $this->participant,
            $isCancelled ? 'kegiatan.cancelled' : 'kegiatan.updated',
            $isCancelled
                ? "Kegiatan '{$this->activity->name}' telah dibatalkan."
                : "Terdapat perubahan informasi pada kegiatan '{$this->activity->name}'.",
            route('kegiatan.show', $this->activity->id, false),
            [
                'activity_id' => $this->activity->id,
                'change_type' => $this->changeType,
            ]
        );
    }
}