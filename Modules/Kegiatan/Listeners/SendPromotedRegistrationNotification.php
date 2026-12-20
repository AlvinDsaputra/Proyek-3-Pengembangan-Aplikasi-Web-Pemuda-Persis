<?php

namespace Modules\Kegiatan\Listeners;

use Modules\Kegiatan\Events\ActivityRegistrationPromoted;
use Modules\Kegiatan\Jobs\SendRegistrationPromotedEmailJob;

class SendPromotedRegistrationNotification
{
    public function handle(ActivityRegistrationPromoted $event): void
    {
        SendRegistrationPromotedEmailJob::dispatch($event->registration);
    }
}