<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
<<<<<<< HEAD
use Illuminate\Database\Eloquent\Relations\HasMany;
=======
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d

class IncomingLetter extends Model
{
    protected $table = 'incoming_letters';

<<<<<<< HEAD
    public const STATUS_TERCATAT        = 'Tercatat';
    public const STATUS_DIARSIPKAN      = 'Diarsipkan';
    public const STATUS_DITINDAKLANJUTI = 'Ditindaklanjuti';
    public const STATUS_DIHAPUS         = 'Sudah Dihapus';
=======
    public const STATUS_TERCATAT       = 'Tercatat';
    public const STATUS_DIARSIPKAN     = 'Diarsipkan';
    public const STATUS_DITINDAKLANJUTI = 'Ditindaklanjuti';
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d

    public const STATUSES = [
        self::STATUS_TERCATAT,
        self::STATUS_DIARSIPKAN,
        self::STATUS_DITINDAKLANJUTI,
    ];

    protected $fillable = [
<<<<<<< HEAD
        'letter_number', 'received_date', 'sender', 'subject', 'category',
        'status', 'file_path', 'original_name',
        'uploaded_by', 'status_changed_by', 'status_changed_at',
    ];

    protected $casts = [
        'received_date'     => 'date',
        'status_changed_at' => 'datetime',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
=======
        'document_id', 'letter_number', 'sender', 'subject',
        'status', 'status_changed_by', 'status_changed_at',
    ];

    protected $casts = ['status_changed_at' => 'datetime'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

<<<<<<< HEAD
    public function histories(): HasMany
    {
        return $this->hasMany(IncomingLetterHistory::class)->latest();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DIHAPUS);
=======
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('document', fn ($q) => $q->aktif());
>>>>>>> 31aa2082266acf6837d1286f7360374e0481a67d
    }
}