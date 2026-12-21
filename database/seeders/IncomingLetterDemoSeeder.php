<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Support\PlaceholderPdf;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\DokumenAset\Services\IncomingLetterService;
use Modules\SuratKeluar\Models\LetterType;

class IncomingLetterDemoSeeder extends Seeder
{
    public function run(): void
    {
        $sekretaris = User::whereHas(
            'roles',
            fn ($q) => $q->where('slug', 'sekretaris')
        )->first();

        if (! $sekretaris) {
            $this->command?->warn(
                'User sekretaris belum tersedia. Jalankan seeder user terlebih dahulu.'
            );

            return;
        }

        $codes = [
            'Undangan' => 'C.6',
            'Permohonan' => 'C.7',
            'Pemberitahuan' => 'C.3',
            'Edaran' => 'C.3',
        ];

        foreach ($this->letters() as $row) {
            $code = $codes[$row['category']] ?? null;
            $type = $code ? LetterType::where('code', $code)->first() : null;

            if (! $type) {
                throw new \RuntimeException('Jenis surat master belum tersedia untuk '.$row['category']);
            }

            $slug = Str::slug($row['number']);
            $path = IncomingLetterService::DIRECTORY."/demo-{$slug}.pdf";

            Storage::disk(IncomingLetterService::DISK)
                ->put($path, PlaceholderPdf::make($row));

            $changed = $row['status'] !== IncomingLetter::STATUS_TERCATAT;

            IncomingLetter::updateOrCreate(
                [
                    'letter_number' => $row['number'],
                    'sender' => $row['sender'],
                ],
                [
                    'received_date' => $row['date'],
                    'subject' => $row['subject'],
                    'letter_type_id' => $type->id,
                    'category' => $type->name,
                    'status' => $row['status'],
                    'file_path' => $path,
                    'original_name' => "surat-{$slug}.pdf",
                    'uploaded_by' => $sekretaris->id,
                    'status_changed_by' => $changed ? $sekretaris->id : null,
                    'status_changed_at' => $changed
                        ? Carbon::parse($row['date'])->addDays(2)
                        : null,
                ]
            );
        }

        $this->command?->info(
            count($this->letters()).' surat masuk contoh siap.'
        );
    }

    private function letters(): array
    {
        $t = IncomingLetter::STATUS_TERCATAT;
        $a = IncomingLetter::STATUS_DIARSIPKAN;
        $f = IncomingLetter::STATUS_DITINDAKLANJUTI;

        return [
            [
                'number' => '012/PC-Soreang/IX/2026',
                'date' => '2025-09-03',
                'sender' => 'PC Pemuda Persis Soreang',
                'subject' => 'Undangan Rapat Kerja Cabang',
                'category' => 'Undangan',
                'status' => $f,
            ],
            [
                'number' => '045/DISPORA/IX/2026',
                'date' => '2025-09-14',
                'sender' => 'Dinas Pemuda dan Olahraga Kab. Bandung',
                'subject' => 'Permohonan Data Kepengurusan Pemuda',
                'category' => 'Permohonan',
                'status' => $f,
            ],
            [
                'number' => '003/PW-Jabar/IX/2026',
                'date' => '2026-09-22',
                'sender' => 'PW Pemuda Persis Jawa Barat',
                'subject' => 'Pemberitahuan Jadwal Musyawarah Wilayah',
                'category' => 'Pemberitahuan',
                'status' => $a,
            ],
            [
                'number' => '118/PP-PemudaPersis/X/2026',
                'date' => '2026-10-02',
                'sender' => 'Pimpinan Pusat Pemuda Persis',
                'subject' => 'Edaran Pelaksanaan Program Kaderisasi Nasional',
                'category' => 'Edaran',
                'status' => $a,
            ],
            [
                'number' => '027/PC-Margahayu/X/2026',
                'date' => '2026-10-09',
                'sender' => 'PC Pemuda Persis Margahayu',
                'subject' => 'Permohonan Narasumber Kajian Bulanan',
                'category' => 'Permohonan',
                'status' => $f,
            ],
            [
                'number' => '061/KEMENAG/X/2026',
                'date' => '2026-10-17',
                'sender' => 'Kantor Kementerian Agama Kab. Bandung',
                'subject' => 'Undangan Sosialisasi Program Keagamaan',
                'category' => 'Undangan',
                'status' => $a,
            ],
            [
                'number' => '009/PD-Persis/X/2026',
                'date' => '2026-10-28',
                'sender' => 'Pimpinan Daerah Persis Kab. Bandung',
                'subject' => 'Undangan Tabligh Akbar Milad Persis',
                'category' => 'Undangan',
                'status' => $f,
            ],
            [
                'number' => '074/MUI/XI/2026',
                'date' => '2026-11-05',
                'sender' => 'MUI Kab. Bandung',
                'subject' => 'Pemberitahuan Pergantian Jadwal Pembinaan Mubaligh',
                'category' => 'Pemberitahuan',
                'status' => $t,
            ],
            [
                'number' => '031/KT-Cangkuang/XI/2026',
                'date' => '2026-11-12',
                'sender' => 'Karang Taruna Kecamatan Cangkuang',
                'subject' => 'Permohonan Peminjaman Aula Sekretariat',
                'category' => 'Permohonan',
                'status' => $t,
            ],
            [
                'number' => '019/PC-Ciparay/XI/2026',
                'date' => '2026-11-20',
                'sender' => 'PC Pemuda Persis Ciparay',
                'subject' => 'Undangan Pelatihan Kader Dakwah',
                'category' => 'Undangan',
                'status' => $t,
            ],
            [
                'number' => '052/DISPORA/XII/2026',
                'date' => '2026-12-02',
                'sender' => 'Dinas Pemuda dan Olahraga Kab. Bandung',
                'subject' => 'Edaran Pelaporan Kegiatan Akhir Tahun',
                'category' => 'Edaran',
                'status' => $t,
            ],
            [
                'number' => '006/PD-KotaBdg/XII/2026',
                'date' => '2026-12-08',
                'sender' => 'PD Pemuda Persis Kota Bandung',
                'subject' => 'Undangan Silaturahmi Antar Pimpinan Daerah',
                'category' => 'Undangan',
                'status' => $t,
            ],
        ];
    }
}   