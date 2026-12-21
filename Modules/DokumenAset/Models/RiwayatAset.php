<?php

namespace Modules\DokumenAset\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatAset extends Model
{
    public const ACTION_DICATAT = 'dicatat';
    public const ACTION_DIPERBARUI = 'diperbarui';
    public const ACTION_DIARSIPKAN = 'diarsipkan';
    public const ACTION_DIPULIHKAN = 'dipulihkan';

    // Tabel hanya punya created_at, tidak ada updated_at
    public const UPDATED_AT = null;

    protected $table = 'asset_histories';

    protected $fillable = [
        'asset_id',
        'action',
        'description',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'asset_id');
    }
}
