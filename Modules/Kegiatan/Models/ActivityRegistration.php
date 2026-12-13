<?php

namespace Modules\Kegiatan\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\SharedCore\Models\ProvincialBranch;

class ActivityRegistration extends Model
{
    protected $fillable = [
        'activity_id', 'user_id', 'name', 'npa', 'asal_pc_code',
        'status', 'registered_at', 'waitlisted_at', 'waitlist_sequence', 'cancellation_reason', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'waitlisted_at' => 'datetime',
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

    public function attendances(): HasMany
    {
        return $this->hasMany(ActivitySessionAttendance::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'cancelled' => 'Dibatalkan',
            'waitlisted' => 'Daftar tunggu',
            default => 'Terdaftar',
        };
    }
}
