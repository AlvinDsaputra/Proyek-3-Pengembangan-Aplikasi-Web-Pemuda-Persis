<?php

namespace Modules\SuratKeluar\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\SharedCore\Models\OrganizationalPeriod;

class OutgoingLetter extends Model
{
    protected $table = 'outgoing_letters';

    protected $fillable = [
        'organizational_period_id',
        'letter_type_id',
        'letter_destination_code_id',
        'letter_template_id',
        'created_by',
        'approved_by',
        'sequence_number',
        'letter_number',
        'letter_date',
        'subject',
        'recipient_name',
        'recipient_address',
        'attachment',
        'body',
        'status',
        'revision_note',
        'submitted_at',
        'approved_at',
        'pdf_path',
        'verification_token',
        'variables_data',
    ];

    protected $casts = [
        'letter_date'    => 'date',
        'submitted_at'   => 'datetime',
        'approved_at'    => 'datetime',
        'variables_data' => 'array',
    ];

    public function organizationalPeriod(): BelongsTo
    {
        return $this->belongsTo(OrganizationalPeriod::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }

    public function letterTemplate(): BelongsTo
    {
        return $this->belongsTo(LetterTemplate::class);
    }

    public function letterDestinationCode(): BelongsTo
    {
        return $this->belongsTo(LetterDestinationCode::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(LetterApprovalLog::class, 'outgoing_letter_id')->latest('created_at');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'revision_needed']);
    }

    public function isApprovedOrFinal(): bool
    {
        return in_array($this->status, ['approved', 'final'], true);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', 'draft');
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('created_by', $userId);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft'            => 'Draft',
            'pending_approval' => 'Menunggu Persetujuan',
            'revision_needed'  => 'Perlu Revisi',
            'approved'         => 'Disetujui',
            'final'            => 'Final',
            default            => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft'            => 'gray',
            'pending_approval' => 'yellow',
            'revision_needed'  => 'red',
            'approved'         => 'green',
            'final'            => 'blue',
            default            => 'gray',
        };
    }
}
