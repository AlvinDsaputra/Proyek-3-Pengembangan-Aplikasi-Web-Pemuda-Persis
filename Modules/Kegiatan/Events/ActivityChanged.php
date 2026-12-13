<?php

namespace Modules\Kegiatan\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Kegiatan\Models\Activity;

final class ActivityChanged
{
    use Dispatchable, SerializesModels;

    /**
     * @param  array<string, array{from: mixed, to: mixed}>  $changes
     */
    public function __construct(
        public Activity $activity,
        public string $changeType,
        public array $changes = [],
    ) {}
}
