<?php

namespace Modules\Kegiatan\Listeners;

use Modules\Kegiatan\Events\ActivityChanged;
use Modules\Kegiatan\Jobs\SendActivityChangedEmailJob;
use Modules\Kegiatan\Models\ActivityRegistration;

class SendActivityChangedNotification
{
    public function handle(ActivityChanged $event): void
    {
        $registrations = ActivityRegistration::query()
            ->where('activity_id', $event->activity->id)
            ->whereIn('status', ['registered', 'waitlisted'])
            ->with('user')
            ->get();

        foreach ($registrations as $registration) {
            if (! $registration->user || blank($registration->user->email)) {
                continue;
            }

            SendActivityChangedEmailJob::dispatch(
                $event->activity,
                $registration->user,
                $event->changeType,
                $event->changes,
            );
        }
    }
}