<?php

namespace Modules\DokumenAset\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\DokumenAset\Observers\AsetObserver;

#[ObservedBy([AsetObserver::class])]
class Aset extends Model
{
    public const STATUS_TERCATAT = 'Tercatat';
    public const STATUS_DIARSIPKAN = 'Diarsipkan';

    protected $table = 'assets';

    // created_by dan photo_path sengaja tidak fillable, diisi dari controller
    protected $fillable = [
        'inventory_number',
        'name',
        'asset_type_id',
        'asset_condition_id',
        'acquired_at',
        'quantity',
        'acquisition_price',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'quantity' => 'integer',
            'acquisition_price' => 'integer',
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

    public function isDiarsipkan(): bool
    {
        return $this->status === self::STATUS_DIARSIPKAN;
    }

    /**
     * Filter yang dipakai bersama oleh daftar aset dan rekap Excel.
     * Bawaannya Tercatat, Diarsipkan hanya tampil kalau difilter.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeApplyFilters(Builder $query, array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $status = ($filters['status'] ?? null) === self::STATUS_DIARSIPKAN
            ? self::STATUS_DIARSIPKAN
            : self::STATUS_TERCATAT;

        return $query
            ->where('status', $status)
            ->when($search !== '', function (Builder $q) use ($search) {
                $q->where(function (Builder $w) use ($search) {
                    $w->where('name', 'like', "%{$search}%")
                        ->orWhere('inventory_number', 'like', "%{$search}%");
                });
            })
            ->when(! empty($filters['asset_type_id']), function (Builder $q) use ($filters) {
                $q->where('asset_type_id', (int) $filters['asset_type_id']);
            })
            ->when(! empty($filters['asset_condition_id']), function (Builder $q) use ($filters) {
                $q->where('asset_condition_id', (int) $filters['asset_condition_id']);
            })
            ->when(! empty($filters['tanggal_dari']), function (Builder $q) use ($filters) {
                $q->whereDate('acquired_at', '>=', $filters['tanggal_dari']);
            })
            ->when(! empty($filters['tanggal_sampai']), function (Builder $q) use ($filters) {
                $q->whereDate('acquired_at', '<=', $filters['tanggal_sampai']);
            });
    }
}
