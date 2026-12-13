<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatAset extends Model
{
    // Tabel hanya punya created_at, tidak ada updated_at
    public const UPDATED_AT = null;

    protected $table = 'asset_histories';

    protected $fillable = [
        'asset_id',
        'actor_id',
        'action',
        'description',
    ];

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'asset_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
