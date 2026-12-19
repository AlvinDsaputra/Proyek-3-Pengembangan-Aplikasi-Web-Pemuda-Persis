<?php

namespace Modules\Kegiatan\Models;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Activity extends Model
{
    protected $table = 'activities';

    protected $fillable = [
        'department_id',
        'created_by',
        'name',
        'slug',
        'speaker_name',
        'location',
        'contact_person',
        'start_datetime',
        'end_datetime',
        'quota',
        'status',
        'cancellation_reason',
        'description',
        'poster_path',
    ];

    protected $casts = [
        'start_datetime' => 'datetime',
        'end_datetime' => 'datetime',
        'quota' => 'integer',
    ];

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeRegistrationOpen(Builder $query): Builder
    {
        $threshold = now('Asia/Jakarta')->addDay()->startOfDay()->format('Y-m-d H:i:s');

        return $query
            ->where('status', 'published')
            ->whereHas('sessions')
            ->whereDoesntHave('sessions', fn (Builder $sessions): Builder => $sessions->where('start_datetime', '<', $threshold));
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path
            ? Storage::disk('public')->url($this->poster_path)
            : null;
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(ActivityRegistration::class);
    }

    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->where('status', 'registered');
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(ActivityEvaluation::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ActivitySession::class)->orderBy('start_datetime')->orderBy('id');
    }

    public function registrationDeadline(): ?CarbonImmutable
    {
        $firstSession = $this->relationLoaded('sessions') ? $this->sessions->sortBy('start_datetime')->first() : $this->sessions()->first();

        return $firstSession?->startsAt()->startOfDay();
    }

    public function beforeRegistrationDeadline(): bool
    {
        $deadline = $this->registrationDeadline();

        return $deadline !== null && now('Asia/Jakarta')->lt($deadline);
    }

    public function registrationIsOpen(): bool
    {
        return $this->status === 'published' && $this->beforeRegistrationDeadline();
    }

    public function registrationStatusLabel(): string
    {
        if ($this->status === 'published') {
            return $this->beforeRegistrationDeadline() ? 'Dibuka' : 'Ditutup';
        }

        return $this->statusLabel();
    }

    public function cancellationIsOpen(): bool
    {
        return in_array($this->status, ['published', 'closed'], true) && $this->beforeRegistrationDeadline();
    }

    public function remainingQuota(): int
    {

        $count = $this->active_registrations_count ?? $this->activeRegistrations()->count();

        return max(0, $this->quota - $count);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draf',
            'published' => 'Dibuka',
            'closed' => 'Ditutup',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }
}
