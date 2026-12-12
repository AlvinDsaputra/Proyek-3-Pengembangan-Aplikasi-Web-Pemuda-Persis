<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\SuratKeluar\Models\LetterVariable;

class LetterVariableSeeder extends Seeder
{
    public function run(): void
    {
        $system = LetterVariable::SOURCE_SYSTEM;
        $form   = LetterVariable::SOURCE_FORM;
        $input  = LetterVariable::SOURCE_INPUT;

        $variables = [
            // Pembuka — sama untuk semua jenis surat
            ['key' => 'nomor_surat',      'label' => 'Nomor Surat',          'group' => 'pembuka', 'source' => $system],
            ['key' => 'lampiran',         'label' => 'Lampiran',             'group' => 'pembuka', 'source' => $form],
            ['key' => 'perihal',          'label' => 'Perihal',              'group' => 'pembuka', 'source' => $form],
            ['key' => 'kepada',           'label' => 'Kepada (Penerima)',    'group' => 'pembuka', 'source' => $form],
            ['key' => 'tanggal_masehi',   'label' => 'Tanggal Masehi',       'group' => 'pembuka', 'source' => $system],
            ['key' => 'tanggal_hijriyah', 'label' => 'Tanggal Hijriyah',     'group' => 'pembuka', 'source' => $system],
            ['key' => 'kota',             'label' => 'Kota Penandatanganan', 'group' => 'pembuka', 'source' => $input,
                'placeholder' => 'Contoh: Bandung', 'max_length' => 50],

            // Isi — berbeda tiap jenis surat
            ['key' => 'nama_kegiatan',         'label' => 'Nama Kegiatan',          'group' => 'isi', 'source' => $input,
                'placeholder' => 'Contoh: Tautsiqul Jamiyah PC Pemuda Persis se-Kab. Bandung', 'max_length' => 150],
            // Dipilih lewat kalender; hari & tanggal Hijriah disusun sistem
            ['key' => 'hari_tanggal_kegiatan', 'label' => 'Hari, Tanggal Kegiatan', 'group' => 'isi', 'source' => $input,
                'input_type' => 'hari_tanggal', 'placeholder' => null, 'max_length' => null],
            ['key' => 'waktu_kegiatan',        'label' => 'Waktu Kegiatan',         'group' => 'isi', 'source' => $input,
                'placeholder' => 'Contoh: Pukul 09.00 WIB s.d. selesai', 'max_length' => 50],
            ['key' => 'tempat_kegiatan',       'label' => 'Tempat Kegiatan',        'group' => 'isi', 'source' => $input,
                'placeholder' => 'Contoh: Kantor PD Pemuda Persis Kab. Bandung', 'max_length' => 150],
            ['key' => 'keterangan_undangan',   'label' => 'Keterangan Undangan',    'group' => 'isi', 'source' => $input,
                'input_type' => 'textarea', 'placeholder' => 'Contoh: Ketua PC beserta 1 orang tasykil', 'max_length' => 300],
            // Isi bebas untuk template umum (jenis surat tanpa template khusus)
            ['key' => 'isi_surat',             'label' => 'Isi Surat',              'group' => 'isi', 'source' => $input,
                'input_type' => 'textarea', 'placeholder' => 'Tulis isi surat di antara kalimat pembuka dan penutup.', 'max_length' => 3000],

            // Penutup — sama untuk semua jenis surat
            ['key' => 'nama_ketua',      'label' => 'Nama Ketua',      'group' => 'penutup', 'source' => $system],
            ['key' => 'npa_ketua',       'label' => 'NPA Ketua',       'group' => 'penutup', 'source' => $system],
            ['key' => 'nama_sekretaris', 'label' => 'Nama Sekretaris', 'group' => 'penutup', 'source' => $system],
            ['key' => 'npa_sekretaris',  'label' => 'NPA Sekretaris',  'group' => 'penutup', 'source' => $system],
        ];

        foreach ($variables as $variable) {
            LetterVariable::updateOrCreate(['key' => $variable['key']], $variable);
        }
    }
}
