<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Modules\DokumenAset\Observers\AsetObserver;

#[ObservedBy([AsetObserver::class])]
class Aset extends Model
{
    public const STATUS_TERCATAT = 'Tercatat';
    public const STATUS_DIPERBARUI = 'Diperbarui';
    public const STATUS_DIHAPUS = 'Sudah Dihapus';

    protected $table = 'assets';

    // created_by sengaja tidak fillable, diisi di controller dari user yang login
    protected $fillable = [
        'inventory_number',
        'name',
        'asset_type_id',
        'asset_condition_id',
        'acquired_at',
        'quantity',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'quantity' => 'integer',
        ];
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AssetType::class, 'asset_type_id');
    }

    public function condition(): BelongsTo
    {
        return $this->belongsTo(AssetCondition::class, 'asset_condition_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(RiwayatAset::class, 'asset_id');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DIHAPUS);
    }

    public function isDihapus(): bool
    {
        return $this->status === self::STATUS_DIHAPUS;
    }
}
