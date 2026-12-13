<?php

namespace Modules\Kegiatan\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ActivitySession extends Model
{
    protected $fillable = [
        'activity_id', 'name', 'start_datetime', 'end_datetime', 'mode', 'location', 'meeting_url',
        'exception_notes', 'exceptions_recorded_by', 'exceptions_recorded_at',
    ];

    protected function casts(): array
    {
        return ['start_datetime' => 'datetime', 'end_datetime' => 'datetime', 'exceptions_recorded_at' => 'datetime'];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ActivitySessionAttendance::class);
    }

    public function startsAt(): CarbonImmutable
    {
        // Jadwal disimpan sebagai waktu lokal WIB, mengikuti form kegiatan.
        return CarbonImmutable::parse($this->getRawOriginal('start_datetime'), 'Asia/Jakarta');
    }

    public function modeLabel(): string
    {
        return $this->mode === 'online' ? 'Online' : 'Offline';
    }
}

