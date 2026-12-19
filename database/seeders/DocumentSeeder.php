<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\DocumentCategory;
use Modules\DokumenAset\Models\DocumentHistory;

/**
 * Data dummy modul Dokumen (kategori + dokumen + riwayat unggah).
 * Aman dijalankan berulang: data yang sudah ada tidak diduplikasi.
 *
 * Jalankan sendiri:  php artisan db:seed --class=DocumentSeeder
 */
class DocumentSeeder extends Seeder
{
    public function run(): void
    {
        $sekretaris = User::where('email', 'sekretaris@test.com')->first();
        $bidangAdmin = User::where('email', 'bidang.admin@test.com')->first();

        if (! $sekretaris || ! $bidangAdmin) {
            $this->command?->warn('Akun sekretaris@test.com / bidang.admin@test.com belum ada. Jalankan seeder pengguna lebih dulu.');

            return;
        }

        // 1. Kategori (topik/bidang, bukan tipe dokumen)
        $categories = [];
        foreach (['Kepengurusan', 'Keuangan', 'Kegiatan', 'Kesekretariatan', 'Kaderisasi'] as $name) {
            $categories[$name] = DocumentCategory::firstOrCreate(['name' => $name]);
        }

        // 2. Dokumen contoh
        $documents = [
            [
                'title' => 'Pedoman Administrasi dan Kesekretariatan Pemuda Persis',
                'type' => 'Pedoman',
                'category' => 'Kesekretariatan',
                'is_public' => true,
                'status' => Document::STATUS_TERCATAT,
                'uploader' => $bidangAdmin,
            ],
            [
                'title' => 'SK Pembentukan Panitia Musyda X PD Kab. Bandung',
                'type' => 'Surat Keputusan',
                'category' => 'Kepengurusan',
                'is_public' => false,
                'status' => Document::STATUS_TERCATAT,
                'uploader' => $sekretaris,
            ],
            [
                'title' => 'Dokumentasi Foto dan Rekap Tautsiqul Jamiyah 2026',
                'type' => 'Dokumen Kegiatan',
                'category' => 'Kegiatan',
                'is_public' => true,
                'status' => Document::STATUS_TERCATAT,
                'uploader' => $bidangAdmin,
            ],
            [
                'title' => 'Laporan Keuangan dan Notulensi Rapat Pleno Semester II 2026',
                'type' => 'Lainnya',
                'category' => 'Keuangan',
                'is_public' => false,
                'status' => Document::STATUS_TERCATAT,
                'uploader' => $sekretaris,
            ],
            [
                'title' => 'Peraturan Organisasi tentang Kaderisasi Anggota',
                'type' => 'Peraturan',
                'category' => 'Kaderisasi',
                'is_public' => true,
                'status' => Document::STATUS_TERCATAT,
                'uploader' => $sekretaris,
            ],
            [
                // Contoh dokumen yang sudah dihapus (soft delete), tidak tampil di daftar
                'title' => 'Draf Awal Susunan Kepanitiaan (Revisi Lama)',
                'type' => 'Lainnya',
                'category' => 'Kepengurusan',
                'is_public' => false,
                'status' => Document::STATUS_DIHAPUS,
                'uploader' => $bidangAdmin,
            ],
        ];

        foreach ($documents as $row) {
            if (Document::where('title', $row['title'])->exists()) {
                continue;
            }

            $fileName = Str::slug($row['title']).'.pdf';
            $path = 'documents/seed-'.$fileName;
            Storage::disk('local')->put($path, $this->makePdf('Dokumen dummy: '.$row['title']));

            $document = Document::create([
                'title' => $row['title'],
                'type' => $row['type'],
                'document_category_id' => $categories[$row['category']]->id,
                'file_path' => $path,
                'original_name' => $fileName,
                'is_public' => $row['is_public'],
                'status' => $row['status'],
                'uploaded_by' => $row['uploader']->id,
            ]);

            // Riwayat dasar. Hapus bagian ini kalau nanti DocumentObserver
            // sudah otomatis mencatat riwayat, supaya tidak ganda.
            DocumentHistory::create([
                'document_id' => $document->id,
                'user_id' => $row['uploader']->id,
                'action' => 'upload',
                'description' => 'Data contoh (seeder)',
            ]);
        }
    }

    /** Membuat PDF satu halaman sangat sederhana, supaya tombol Unduh bisa dicoba. */
    private function makePdf(string $text): string
    {
        $text = addcslashes(Str::ascii($text), '()\\');
        $stream = "BT /F1 12 Tf 20 50 Td ({$text}) Tj ET";

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 100] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer
<< /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }
}
