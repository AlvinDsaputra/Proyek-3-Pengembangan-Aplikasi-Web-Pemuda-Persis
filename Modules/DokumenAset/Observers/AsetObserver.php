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
        'acquisition_price' => 'Harga perolehan',
        'description' => 'Keterangan',
        'photo_path' => 'Gambar',
    ];

    public function created(Aset $aset): void
    {
        $this->catat($aset, RiwayatAset::ACTION_DICATAT, 'Aset baru dicatat');
    }

    public function updated(Aset $aset): void
    {
        // Status hanya berubah lewat pengarsipan atau pemulihan
        if ($aset->wasChanged('status')) {
            $this->catatPerubahanStatus($aset);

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

    private function catatPerubahanStatus(Aset $aset): void
    {
        if ($aset->isDiarsipkan()) {
            $this->catat($aset, RiwayatAset::ACTION_DIARSIPKAN, 'Aset diarsipkan');

            return;
        }

        $this->catat($aset, RiwayatAset::ACTION_DIPULIHKAN, 'Aset dipulihkan menjadi Tercatat');
    }

    private function catat(Aset $aset, string $action, string $description): void
    {
        $aset->histories()->create([
            'action' => $action,
            'description' => $description,
        ]);

        // Log sistem SharedCore (tidak terlihat pengguna), sesuai panduan
        $user = Auth::user();

        if ($user !== null) {
            AuditLogService::record($user, $action, 'DokumenAset', $aset);
        }
    }
}
