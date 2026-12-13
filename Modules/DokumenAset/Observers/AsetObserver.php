<?php

namespace Modules\DokumenAset\Observers;

use Illuminate\Support\Facades\Auth;
use Modules\DokumenAset\Models\Aset;
use Modules\DokumenAset\Models\RiwayatAset;
use Modules\SharedCore\Services\AuditLogService;

class AsetObserver
{
    private const FIELD_LABELS = [
        'inventory_number' => 'Nomor inventaris',
        'name' => 'Nama aset',
        'asset_type_id' => 'Jenis',
        'asset_condition_id' => 'Kondisi',
        'acquired_at' => 'Tanggal perolehan',
        'quantity' => 'Jumlah',
        'description' => 'Keterangan',
    ];

    public function created(Aset $aset): void
    {
        $this->catat($aset, RiwayatAset::ACTION_DICATAT, 'Aset baru dicatat');
    }

    public function updated(Aset $aset): void
    {
        // Soft delete: status berubah menjadi Sudah Dihapus
        if ($aset->wasChanged('status') && $aset->isDihapus()) {
            $this->catat($aset, RiwayatAset::ACTION_DIHAPUS, 'Aset ditandai Sudah Dihapus');

            return;
        }

        // Hanya nama kolom yang dicatat, bukan isi data lama
        $diubah = collect(self::FIELD_LABELS)
            ->filter(fn (string $label, string $kolom) => $aset->wasChanged($kolom))
            ->values()
            ->all();

        if ($diubah === []) {
            return;
        }

        $this->catat(
            $aset,
            RiwayatAset::ACTION_DIPERBARUI,
            'Data diubah: ' . implode(', ', $diubah)
        );
    }

    private function catat(Aset $aset, string $action, string $description): void
    {
        $user = Auth::user();

        $aset->histories()->create([
            'actor_id' => $user?->id,
            'action' => $action,
            'description' => $description,
        ]);

        if ($user !== null) {
            AuditLogService::record($user, $action, 'DokumenAset', $aset);
        }
    }
}
