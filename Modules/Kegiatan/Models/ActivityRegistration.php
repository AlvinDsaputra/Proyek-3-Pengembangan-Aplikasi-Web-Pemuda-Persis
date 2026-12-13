<?php

namespace Modules\Kegiatan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\SharedCore\Models\ProvincialBranch;

class ActivityRegistration extends Model
{
    protected $fillable = [
        'activity_id', 'user_id', 'name', 'npa', 'asal_pc_code',
        'registration_source', 'status', 'attendance_status', 'registered_at',
        'cancellation_reason', 'cancellation_requested_at', 'cancelled_at', 'confirmed_by',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'cancellation_requested_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(ProvincialBranch::class, 'asal_pc_code', 'code');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'registered');
    }

    public function statusLabel(): string
    {
        if ($this->status === 'cancelled') {
            return 'Dibatalkan';
        }

        return $this->cancellation_requested_at ? 'Menunggu konfirmasi pembatalan' : 'Terdaftar';
    }

    public function attendanceLabel(): string
    {
        return match ($this->attendance_status) {
            'present' => 'Hadir',
            'absent' => 'Tidak Hadir',
            default => 'Belum diselaraskan',
        };
    }
}
