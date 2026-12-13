<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'C.1',  'name' => 'Keputusan / Ketetapan', 'description' => 'Surat Keputusan atau Ketetapan resmi PD Pemuda Persis Kab. Bandung'],
            ['code' => 'C.2',  'name' => 'Keterangan / Mandat / Tugas / Rekomendasi', 'description' => 'Surat Keterangan, Mandat, Tugas, atau Rekomendasi pengurus'],
            ['code' => 'C.3',  'name' => 'Edaran / Pengumuman / Pernyataan / Pemberitahuan', 'description' => 'Surat Edaran, Pengumuman, Pernyataan Sikap, atau Pemberitahuan'],
            ['code' => 'C.4',  'name' => 'Instruksi / Perintah / Tausiyah', 'description' => 'Surat Instruksi, Perintah, atau Tausiyah organisasi'],
            ['code' => 'C.5',  'name' => 'Laporan', 'description' => 'Surat penyampaian laporan kegiatan atau kepengurusan'],
            ['code' => 'C.6',  'name' => 'Undangan', 'description' => 'Surat Undangan rapat, tautsiqul jamiyah, musyawarah, atau kegiatan'],
            ['code' => 'C.7',  'name' => 'Permohonan / Pengajuan', 'description' => 'Surat Permohonan izin, peminjaman tempat, narasumber, atau pengajuan'],
            ['code' => 'C.8',  'name' => 'Pengantar / Kiriman', 'description' => 'Surat Pengantar berkas atau pengiriman dokumen'],
            ['code' => 'C.9',  'name' => 'Mutasi', 'description' => 'Surat Mutasi keanggotaan atau kepengurusan'],
            ['code' => 'C.10', 'name' => 'Peringatan', 'description' => 'Surat Peringatan organisasi'],
        ];

        foreach ($types as $type) {
            DB::table('letter_types')->updateOrInsert(
                ['code' => $type['code']],
                [
                    'name' => $type['name'],
                    'description' => $type['description'],
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}