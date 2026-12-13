<?php

namespace Modules\Kegiatan\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Kegiatan\Models\ActivityRegistration;

final class ActivityRegistrationPromoted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public ActivityRegistration $registration) {}
}

