<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\DokumenAset\Models\AssetCondition;
use Modules\DokumenAset\Models\AssetType;
use Modules\DokumenAset\Models\Aset;

class AsetDummySeeder extends Seeder
{
    private const TETAP = 'Aset Tetap';
    private const HABIS = 'Habis Pakai';
    private const DIGITAL = 'Digital';

    private const BAIK = 'Baik';
    private const RUSAK = 'Rusak';
    private const HILANG = 'Hilang';

    // Sama dengan penyimpanan gambar di controller (disk privat, folder assets)
    private const FOTO_DISK = 'local';
    private const FOTO_DIR = 'assets';

    // Ekstensi gambar yang dicari di folder database/seeders/foto
    private const FOTO_EKSTENSI = ['png', 'jpg', 'jpeg'];

    /**
     * Tambah baris baru hanya di akhir, karena nomor DMY-xxx mengikuti urutan.
     *
     * Gambar diambil dari database/seeders/foto/{nama-aset}.png (nama diubah jadi slug).
     * Kalau berkasnya tidak ada, aset dibuat tanpa gambar.
     *
     * Kunci 'ubah' dijalankan setelah aset dicatat, supaya riwayatnya terbentuk.
     * Isinya boleh: 'kondisi', 'jumlah', 'harga', dan 'arsip' (true = diarsipkan).
     * Harga null artinya tidak diisi (misalnya barang hibah atau titipan).
     */
    private const DATA = [
        ['nama' => 'Proyektor Epson', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 1, 'harga' => 5500000, 'perolehan' => '2024-02-12', 'keterangan' => 'Dipakai untuk rapat dan kajian'],
        ['nama' => 'Laptop Sekretariat', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 1, 'harga' => 8750000, 'perolehan' => '2023-08-03', 'keterangan' => 'Untuk administrasi surat'],
        ['nama' => 'Printer Canon', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 1, 'harga' => 1850000, 'perolehan' => '2024-05-20', 'keterangan' => null, 'ubah' => ['kondisi' => self::RUSAK]],
        ['nama' => 'Meja Rapat', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 2, 'harga' => 3200000, 'perolehan' => '2022-11-15', 'keterangan' => 'Ruang sekretariat'],
        ['nama' => 'Kursi Lipat', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 40, 'harga' => 6000000, 'perolehan' => '2022-11-15', 'keterangan' => 'Untuk kegiatan', 'ubah' => ['jumlah' => 38]],
        ['nama' => 'Lemari Arsip', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 3, 'harga' => 4500000, 'perolehan' => '2023-01-09', 'keterangan' => 'Penyimpanan dokumen'],
        ['nama' => 'Sound System Portable', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 1, 'harga' => 4200000, 'perolehan' => '2024-07-28', 'keterangan' => null],
        ['nama' => 'Mikrofon Wireless', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 2, 'harga' => 1600000, 'perolehan' => '2024-07-28', 'keterangan' => 'Satu set dengan receiver', 'ubah' => ['kondisi' => self::HILANG, 'jumlah' => 1]],
        ['nama' => 'Papan Tulis', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 1, 'harga' => 750000, 'perolehan' => '2023-03-17', 'keterangan' => null],
        ['nama' => 'Kamera DSLR', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 1, 'harga' => 9800000, 'perolehan' => '2025-04-05', 'keterangan' => 'Dokumentasi kegiatan'],
        ['nama' => 'Tenda Lipat', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 2, 'harga' => 2400000, 'perolehan' => '2026-02-14', 'keterangan' => 'Untuk kegiatan luar ruangan'],
        ['nama' => 'Kertas HVS A4', 'jenis' => self::HABIS, 'kondisi' => self::BAIK, 'jumlah' => 20, 'harga' => 1100000, 'perolehan' => '2026-09-01', 'keterangan' => 'Dalam rim', 'ubah' => ['jumlah' => 12]],
        ['nama' => 'Beras Zakat Fitrah', 'jenis' => self::HABIS, 'kondisi' => self::BAIK, 'jumlah' => 250, 'harga' => null, 'perolehan' => '2026-03-20', 'keterangan' => 'Dalam kg. Diterima lalu dibagikan kepada penerima', 'ubah' => ['jumlah' => 0]],
        ['nama' => 'Lisensi Microsoft 365', 'jenis' => self::DIGITAL, 'kondisi' => self::BAIK, 'jumlah' => null, 'harga' => 1500000, 'perolehan' => '2025-01-10', 'keterangan' => 'Langganan tahunan sekretariat'],
        ['nama' => 'Arsip Foto Kegiatan', 'jenis' => self::DIGITAL, 'kondisi' => self::BAIK, 'jumlah' => null, 'harga' => null, 'perolehan' => '2024-12-31', 'keterangan' => 'Disimpan di penyimpanan daring'],
        ['nama' => 'Bendera Lama (salah input)', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 4, 'harga' => null, 'perolehan' => '2025-09-01', 'keterangan' => 'Dicatat dobel, diarsipkan karena kesalahan input', 'ubah' => ['arsip' => true]],
        ['nama' => 'Kipas Angin Lama', 'jenis' => self::TETAP, 'kondisi' => self::BAIK, 'jumlah' => 2, 'harga' => 600000, 'perolehan' => '2021-06-10', 'keterangan' => 'Rusak berat, diarsipkan setelah diganti unit baru', 'ubah' => ['kondisi' => self::RUSAK, 'arsip' => true]],
    ];

    public function run(): void
    {
        $jenis = AssetType::pluck('id', 'name');
        $kondisi = AssetCondition::pluck('id', 'name');

        // Dicatat atas nama Bidang Administrasi, karena yang boleh ubah hanya pencatatnya
        $pencatat = User::whereHas('roles', fn ($q) => $q->where('slug', 'bidang_administrasi'))
            ->orderBy('id')
            ->first();

        if ($jenis->isEmpty() || $kondisi->isEmpty() || $pencatat === null) {
            $this->command?->error('Jenis aset, kondisi aset, atau user masih kosong. Jalankan seeder utamanya dulu (php artisan migrate:fresh --seed).');

            return;
        }

        $dibuat = 0;
        $diperbarui = 0;

        // Supaya riwayat mencatat pelaku yang benar, bukan "Sistem"
        Auth::setUser($pencatat);

        try {
            foreach (self::DATA as $i => $baris) {
                // Awalan DMY supaya tidak menimpa data asli
                $nomor = sprintf('DMY-%03d', $i + 1);

                $ada = Aset::where('inventory_number', $nomor)->first();

                if ($ada !== null) {
                    $diperbarui += $this->pasangFoto($ada, $baris['nama']) ? 1 : 0;

                    continue;
                }

                $aset = $this->catat($nomor, $baris, $jenis, $kondisi, $pencatat);
                $this->terapkanPerubahan($aset, $baris['ubah'] ?? [], $kondisi);
                $dibuat++;
            }
        } finally {
            Auth::forgetUser();
        }

        $this->command?->info("{$dibuat} aset dummy baru dibuat, gambar diperbarui pada {$diperbarui} aset lama.");
    }

    /**
     * @param  array<string, mixed>  $baris
     */
    private function catat(string $nomor, array $baris, Collection $jenis, Collection $kondisi, User $pencatat): Aset
    {
        $aset = new Aset([
            'inventory_number' => $nomor,
            'name' => $baris['nama'],
            'asset_type_id' => $jenis[$baris['jenis']],
            'asset_condition_id' => $kondisi[$baris['kondisi']],
            'acquired_at' => $baris['perolehan'],
            'quantity' => $baris['jumlah'],
            'acquisition_price' => $baris['harga'],
            'description' => $baris['keterangan'],
            'status' => Aset::STATUS_TERCATAT,
        ]);

        // created_by dan photo_path tidak fillable, diisi langsung seperti di controller
        $aset->created_by = $pencatat->id;
        $aset->photo_path = $this->simpanFoto($nomor, $baris['nama']);
        $aset->save();

        return $aset;
    }

    /**
     * Untuk aset DMY yang sudah ada di database: pasang (atau ganti) gambarnya dengan
     * berkas di folder foto, tanpa mencatat riwayat karena ini hanya melengkapi data contoh.
     *
     * @return bool true kalau gambarnya berubah
     */
    private function pasangFoto(Aset $aset, string $nama): bool
    {
        $path = $this->simpanFoto($aset->inventory_number, $nama);

        if ($path === null) {
            return false;
        }

        $lama = $aset->photo_path;

        if ($lama === $path) {
            return false;
        }

        $aset->photo_path = $path;
        $aset->saveQuietly();

        // Buang gambar lama (misalnya placeholder dari seeder sebelumnya) yang tidak dipakai lagi
        if ($lama !== null) {
            Storage::disk(self::FOTO_DISK)->delete($lama);
        }

        return true;
    }

    /**
     * Menyalin berkas gambar dari database/seeders/foto ke penyimpanan privat.
     *
     * @return string|null Path gambar di penyimpanan, atau null kalau berkasnya tidak ada
     */
    private function simpanFoto(string $nomor, string $nama): ?string
    {
        $sumber = $this->cariBerkasFoto($nama);

        if ($sumber === null) {
            return null;
        }

        $ekstensi = strtolower(pathinfo($sumber, PATHINFO_EXTENSION));

        // Nama berkas tetap, jadi menjalankan seeder berulang menimpa berkas yang sama
        $path = self::FOTO_DIR . '/' . strtolower($nomor) . '.' . $ekstensi;
        Storage::disk(self::FOTO_DISK)->put($path, (string) file_get_contents($sumber));

        return $path;
    }

    private function cariBerkasFoto(string $nama): ?string
    {
        $slug = Str::slug($nama);

        foreach (self::FOTO_EKSTENSI as $ekstensi) {
            $berkas = database_path("seeders/foto/{$slug}.{$ekstensi}");

            if (is_file($berkas)) {
                return $berkas;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    private function terapkanPerubahan(Aset $aset, array $ubah, Collection $kondisi): void
    {
        if ($ubah === []) {
            return;
        }

        $this->ubahData($aset, $ubah, $kondisi);

        // Arsip dilakukan terpisah, setelah data diubah, supaya riwayatnya berurutan
        if (($ubah['arsip'] ?? false) === true) {
            $aset->update(['status' => Aset::STATUS_DIARSIPKAN]);
        }
    }

    /**
     * Status aset tidak ikut berubah, perubahan data hanya masuk riwayat.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function ubahData(Aset $aset, array $ubah, Collection $kondisi): void
    {
        if (isset($ubah['kondisi'])) {
            $aset->asset_condition_id = $kondisi[$ubah['kondisi']];
        }

        if (array_key_exists('jumlah', $ubah)) {
            $aset->quantity = $ubah['jumlah'];
        }

        if (array_key_exists('harga', $ubah)) {
            $aset->acquisition_price = $ubah['harga'];
        }

        if ($aset->isDirty()) {
            $aset->save();
        }
    }
}
