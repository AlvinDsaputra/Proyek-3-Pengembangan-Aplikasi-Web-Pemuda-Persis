<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomingLetter extends Model
{
    protected $table = 'incoming_letters';

    public const STATUS_TERCATAT       = 'Tercatat';
    public const STATUS_DIARSIPKAN     = 'Diarsipkan';
    public const STATUS_DITINDAKLANJUTI = 'Ditindaklanjuti';

    public const STATUSES = [
        self::STATUS_TERCATAT,
        self::STATUS_DIARSIPKAN,
        self::STATUS_DITINDAKLANJUTI,
    ];

    protected $fillable = [
        'document_id', 'letter_number', 'sender', 'subject',
        'status', 'status_changed_by', 'status_changed_at',
    ];

    protected $casts = ['status_changed_at' => 'datetime'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('document', fn ($q) => $q->aktif());
    }
}