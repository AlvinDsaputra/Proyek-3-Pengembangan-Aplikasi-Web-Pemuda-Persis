<?php

namespace Modules\SuratKeluar\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterApprovalLog extends Model
{
    public $timestamps = false;

    protected $table = 'letter_approval_logs';

    public const ACTION_LABELS = [
        'submitted'          => 'Diajukan',
        'resubmitted'        => 'Diajukan Ulang',
        'approved'           => 'Disetujui',
        'revision_requested' => 'Perlu Revisi',
        'rejected'           => 'Ditolak',
        'finalized'          => 'Difinalisasi',
    ];

    protected $fillable = [
        'outgoing_letter_id',
        'user_id',
        'action',
        'from_status',
        'to_status',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function outgoingLetter(): BelongsTo
    {
        return $this->belongsTo(OutgoingLetter::class, 'outgoing_letter_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }
}
