<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model{
    public const TYPES = ['Pedoman', 'Peraturan', 'Surat Keputusan', 'Dokumen Kegiatan', 'Lainnya'];
    public const STATUS_TERCATAT = 'Tercatat';
    public const STATUS_DIARSIPKAN = 'Diarsipkan';

    protected $fillable = [
        'title', 'type','document_category_id', 'file_path', 'original_name', 'is_public', 'status', 'uploaded_by',
    ];
    protected $casts = ['is_public' => 'boolean'];

    public function category(): BelongsTo{
        return $this->belongsTo(DocumentCategory::class, 'document_category_id');
    }
    public function uploader(): BelongsTo{
        return $this->belongsTo(User::class, 'uploaded_by');
    }
    public function histories(): HasMany{
        return $this->hasMany(DocumentHistory::class);
    }

    //dokumen yang belum dihapus (dipakai di daftar dan pencarian)
    public function scopeAktif(Builder $query): Builder{
        return $query->where('status', '!=', self::STATUS_DIARSIPKAN);
    }
    // Siapa yang boleh melihat dokumen privat
    public static function bisaLihatPrivat(User $user): bool{
        return $user->hasPermission('dokumen.create')
            || $user->hasPermission('dokumen.report');
    }
    // Batasi daftar sesuai hak pengguna
    public function scopeDapatDilihatOleh(Builder $query, User $user): Builder{
        return self::bisaLihatPrivat($user)
            ? $query
            : $query->where('is_public', true);
    }
    // dokumen yang sudah diarsipkan
    public function scopeDiarsipkan(Builder $query): Builder {
        return $query->where('status', self::STATUS_DIARSIPKAN);
    }
}
