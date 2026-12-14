<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncomingLetter extends Model
{
    protected $table = 'incoming_letters';

    public const STATUS_TERCATAT        = 'Tercatat';
    public const STATUS_DIARSIPKAN      = 'Diarsipkan';
    public const STATUS_DITINDAKLANJUTI = 'Ditindaklanjuti';
    public const STATUS_DIHAPUS         = 'Sudah Dihapus';

    public const STATUSES = [
        self::STATUS_TERCATAT,
        self::STATUS_DIARSIPKAN,
        self::STATUS_DITINDAKLANJUTI,
    ];

    protected $fillable = [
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
    }

    public function statusChangedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'status_changed_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(IncomingLetterHistory::class)->latest();
    }

    public static function categoryOptions()
    {
        return static::active()->distinct()->orderBy('category')->pluck('category');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DIHAPUS);
    }
}