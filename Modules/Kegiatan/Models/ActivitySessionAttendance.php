<?php

namespace Modules\Kegiatan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivitySessionAttendance extends Model
{
    protected $fillable = ['activity_session_id', 'activity_registration_id', 'status', 'recorded_by', 'recorded_at'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ActivitySession::class, 'activity_session_id');
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(ActivityRegistration::class, 'activity_registration_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public static function labelFor(string $status): string
    {
        return match ($status) {
            'present' => 'Hadir',
            'absent' => 'Tidak Hadir',
            default => 'Belum diputuskan',
        };
    }

    public function statusLabel(): string
    {
        return self::labelFor($this->status);
    }
}

