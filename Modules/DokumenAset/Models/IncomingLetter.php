<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\SuratKeluar\Models\LetterType;

class IncomingLetter extends Model
{
    protected $table = 'incoming_letters';

    public const STATUS_TERCATAT = 'Tercatat';
    public const STATUS_DITINDAKLANJUTI = 'Ditindaklanjuti';
    public const STATUS_DIARSIPKAN = 'Diarsipkan';

    public const STATUSES = [
        self::STATUS_TERCATAT,
        self::STATUS_DITINDAKLANJUTI,
        self::STATUS_DIARSIPKAN,
    ];

    protected $fillable = [
        'letter_number',
        'received_date',
        'sender',
        'subject',
        'category',
        'letter_type_id',
        'status',
        'file_path',
        'original_name',
        'uploaded_by',
    ];

    protected $casts = [
        'received_date' => 'date',
        'status_changed_at' => 'datetime',
        'is_public' => 'boolean',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_TERCATAT,
            self::STATUS_DITINDAKLANJUTI,
        ]);
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_DIARSIPKAN);
    }

    public function isArchived(): bool
    {
        return $this->status === self::STATUS_DIARSIPKAN;
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class, 'letter_type_id');
    }

    public function getLetterTypeNameAttribute(): string
    {
        return $this->letterType?->name ?? $this->category ?? '-';
    }
}