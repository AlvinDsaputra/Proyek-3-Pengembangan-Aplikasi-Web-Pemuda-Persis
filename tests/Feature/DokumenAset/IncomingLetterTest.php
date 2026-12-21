<?php

namespace Tests\Feature\DokumenAset;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;
use Tests\TestCase;
use ZipArchive;

class IncomingLetterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Layout memakai @vite; di tes tidak ada manifest hasil build.
        $this->withoutVite();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
    }

    // ---------------------------------------------------------------- helper

    private function userWithRole(string $roleSlug): User
    {
        $user = User::factory()->create();
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        // Pivot user_roles punya kolom wajib (assigned_by NOT NULL).
        $user->roles()->attach($role->id, [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'letter_number' => '001/PD/XII/2026',
            'received_date' => now()->toDateString(),
            'sender'        => 'PC Pemuda Persis Soreang',
            'subject'       => 'Undangan Rapat Koordinasi',
            'category'      => 'Undangan',
            'file'          => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ], $override);
    }

    private function makeLetter(User $uploader, array $override = []): IncomingLetter
    {
        // Isi diawali %PDF- supaya langsung dianggap PDF asli saat diunduh.
        Storage::disk('local')->put('incoming-letters/contoh.pdf', '%PDF-1.4 isi surat');

        return IncomingLetter::create(array_merge([
            'letter_number' => '002/PD/XII/2026',
            'received_date' => now()->toDateString(),
            'sender'        => 'Dinas Pemuda',
            'subject'       => 'Permohonan Data',
            'category'      => 'Permohonan',
            'status'        => IncomingLetter::STATUS_TERCATAT,
            'file_path'     => 'incoming-letters/contoh.pdf',
            'original_name' => 'contoh.pdf',
            'uploaded_by'   => $uploader->id,
        ], $override));
    }

    private function makePeriod(string $name, string $start, string $end, bool $active = false): OrganizationalPeriod
    {
        return OrganizationalPeriod::create([
            'name'       => $name,
            'start_date' => $start,
            'end_date'   => $end,
            'is_active'  => $active,
        ]);
    }

    /** Nama tab (sheet) pada hasil ekspor Excel. */
    private function sheetNames(string $xlsxContent): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmp, $xlsxContent);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmp) === true, 'File Excel tidak dapat dibuka.');

        $workbook = $zip->getFromName('xl/workbook.xml');
        $zip->close();
        unlink($tmp);

        preg_match_all('/<sheet name="([^"]+)"/', $workbook, $matches);

        return $matches[1];
    }

    /** Seluruh isi teks sheet ke-N (mulai 1) pada hasil ekspor Excel. */
    private function sheetText(string $xlsxContent, int $number = 1): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($tmp, $xlsxContent);

        $zip = new ZipArchive();
        $zip->open($tmp);
        $xml = $zip->getFromName("xl/worksheets/sheet{$number}.xml");
        $zip->close();
        unlink($tmp);

        return html_entity_decode(strip_tags(str_replace('</c>', ' ', $xml)));
    }

    // ------------------------------------------------------------ permission

    public function test_superadmin_tidak_dapat_melihat_surat_masuk(): void
    {
        $this->actingAs($this->userWithRole('superadmin'))
            ->get(route('dokumen-aset.surat-masuk.index'))
            ->assertForbidden();
    }

    public function test_tiga_role_pengurus_dapat_melihat_daftar_surat_masuk(): void
    {
        $this->makeLetter($this->userWithRole('sekretaris'), ['subject' => 'Surat Contoh Terlihat']);

        foreach (['sekretaris', 'bidang_administrasi', 'ketua'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.index'))
                ->assertOk()
                ->assertSee('Surat Contoh Terlihat');
        }
    }

    public function test_anggota_tidak_dapat_melihat_surat_masuk(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'));
        $anggota = $this->userWithRole('anggota');

        $this->actingAs($anggota)->get(route('dokumen-aset.surat-masuk.index'))->assertForbidden();
        $this->actingAs($anggota)->get(route('dokumen-aset.surat-masuk.show', $letter))->assertForbidden();
        $this->actingAs($anggota)->get(route('dokumen-aset.surat-masuk.download', $letter))->assertForbidden();
    }

    public function test_pengunjung_tanpa_login_diarahkan_ke_login(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'));

        $this->get(route('dokumen-aset.surat-masuk.index'))->assertRedirect(route('login'));
        $this->get(route('dokumen-aset.surat-masuk.show', $letter))->assertRedirect(route('login'));
        $this->get(route('dokumen-aset.surat-masuk.download', $letter))->assertRedirect(route('login'));
        $this->get(route('dokumen-aset.surat-masuk.rekap.index'))->assertRedirect(route('login'));
    }

    public function test_hak_akses_rekap_hanya_sekretaris_dan_bidang_administrasi(): void
    {
        $gate = fn (string $slug) => Gate::forUser($this->userWithRole($slug));

        $this->assertTrue($gate('sekretaris')->allows('report', IncomingLetter::class));
        $this->assertTrue($gate('bidang_administrasi')->allows('report', IncomingLetter::class));
        $this->assertFalse($gate('ketua')->allows('report', IncomingLetter::class));
        $this->assertFalse($gate('anggota')->allows('report', IncomingLetter::class));
    }

    // ------------------------------------------------ tanpa public/private

    public function test_surat_masuk_tidak_punya_akses_public_private(): void
    {
        $this->assertFalse(Schema::hasColumn('incoming_letters', 'is_public'));
        $this->assertFalse(Route::has('dokumen-aset.surat-masuk.update-visibility'));

        $letter = $this->makeLetter($this->userWithRole('sekretaris'));

        $this->actingAs($this->userWithRole('sekretaris'))
            ->get(route('dokumen-aset.surat-masuk.show', $letter))
            ->assertOk()
            ->assertDontSee('Akses Surat');
    }

    public function test_status_surat_masuk_hanya_tiga_nilai(): void
    {
        $this->assertSame(
            ['Tercatat', 'Ditindaklanjuti', 'Diarsipkan'],
            IncomingLetter::STATUSES
        );

        $this->assertFalse(defined(IncomingLetter::class.'::STATUS_DIHAPUS'));
    }

    // ------------------------------------------------------------ catat surat

    public function test_sekretaris_dapat_mencatat_surat_masuk(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');

        $this->actingAs($sekretaris)
            ->post(route('dokumen-aset.surat-masuk.store'), $this->payload())
            ->assertRedirect(route('dokumen-aset.surat-masuk.index'))
            ->assertSessionHasNoErrors();

        $letter = IncomingLetter::firstOrFail();
        $this->assertSame('001/PD/XII/2026', $letter->letter_number);
        $this->assertSame(IncomingLetter::STATUS_TERCATAT, $letter->status);
        $this->assertSame($sekretaris->id, $letter->uploaded_by);
        $this->assertSame('surat.pdf', $letter->original_name);

        Storage::disk('local')->assertExists($letter->file_path);
    }

    public function test_bid_administrasi_dan_ketua_tidak_dapat_mencatat_surat_masuk(): void
    {
        foreach (['bidang_administrasi', 'ketua', 'anggota'] as $slug) {
            $user = $this->userWithRole($slug);

            $this->actingAs($user)->get(route('dokumen-aset.surat-masuk.create'))->assertForbidden();

            $this->actingAs($user)
                ->post(route('dokumen-aset.surat-masuk.store'), $this->payload())
                ->assertForbidden();
        }

        $this->assertDatabaseCount('incoming_letters', 0);
    }

    public function test_pencatatan_ditolak_jika_input_tidak_valid(): void
    {
        $this->actingAs($this->userWithRole('sekretaris'));

        // tanpa file
        $this->post(route('dokumen-aset.surat-masuk.store'), $this->payload(['file' => null]))
            ->assertSessionHasErrors('file');

        // tipe file tidak diizinkan
        $this->post(route('dokumen-aset.surat-masuk.store'), $this->payload([
            'file' => UploadedFile::fake()->create('surat.docx', 100),
        ]))->assertSessionHasErrors('file');

        // file lebih dari 5 MB
        $this->post(route('dokumen-aset.surat-masuk.store'), $this->payload([
            'file' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf'),
        ]))->assertSessionHasErrors('file');

        // tanggal terima di masa depan
        $this->post(route('dokumen-aset.surat-masuk.store'), $this->payload([
            'received_date' => now()->addDay()->toDateString(),
        ]))->assertSessionHasErrors('received_date');

        // nomor surat kosong
        $this->post(route('dokumen-aset.surat-masuk.store'), $this->payload(['letter_number' => '']))
            ->assertSessionHasErrors('letter_number');

        $this->assertDatabaseCount('incoming_letters', 0);
    }

    // ------------------------------------------------------------ ubah surat

    public function test_sekretaris_dapat_mengubah_data_dan_mengganti_file_surat(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);
        $oldPath = $letter->file_path;

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.edit', $letter))
            ->assertOk();

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update', $letter), $this->payload([
                'letter_number' => '999/PD/XII/2026',
                'subject'       => 'Perihal Sudah Diubah',
            ]))
            ->assertRedirect(route('dokumen-aset.surat-masuk.show', $letter))
            ->assertSessionHasNoErrors();

        $letter->refresh();
        $this->assertSame('999/PD/XII/2026', $letter->letter_number);
        $this->assertSame('Perihal Sudah Diubah', $letter->subject);
        $this->assertNotSame($oldPath, $letter->file_path);

        Storage::disk('local')->assertExists($letter->file_path);
        Storage::disk('local')->assertMissing($oldPath);
    }

    public function test_ubah_surat_tanpa_file_baru_mempertahankan_file_lama(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);
        $oldPath = $letter->file_path;

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update', $letter), $this->payload(['file' => null]))
            ->assertSessionHasNoErrors();

        $this->assertSame($oldPath, $letter->refresh()->file_path);
        Storage::disk('local')->assertExists($oldPath);
    }

    public function test_surat_diarsipkan_tidak_dapat_diedit(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris, ['status' => IncomingLetter::STATUS_DIARSIPKAN]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.edit', $letter))
            ->assertForbidden();

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update', $letter), $this->payload())
            ->assertForbidden();
    }

    public function test_role_selain_sekretaris_tidak_dapat_mengubah_surat(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'));

        foreach (['bidang_administrasi', 'ketua', 'anggota'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->patch(route('dokumen-aset.surat-masuk.update', $letter), $this->payload())
                ->assertForbidden();
        }

        $this->assertSame('Permohonan Data', $letter->refresh()->subject);
    }

    // ------------------------------------------------------------ daftar surat

    public function test_daftar_memisahkan_tab_aktif_dan_arsip(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, ['subject' => 'Surat Alfa', 'status' => IncomingLetter::STATUS_TERCATAT]);
        $this->makeLetter($sekretaris, ['subject' => 'Surat Gamma', 'status' => IncomingLetter::STATUS_DITINDAKLANJUTI]);
        $this->makeLetter($sekretaris, ['subject' => 'Surat Beta', 'status' => IncomingLetter::STATUS_DIARSIPKAN]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.index'))
            ->assertSee('Surat Alfa')
            ->assertSee('Surat Gamma')
            ->assertDontSee('Surat Beta');

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.index', ['tab' => 'arsip']))
            ->assertSee('Surat Beta')
            ->assertDontSee('Surat Alfa')
            ->assertDontSee('Surat Gamma');
    }

    public function test_filter_status_kategori_dan_pencarian_pada_daftar(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, [
            'subject' => 'Surat Alfa', 'category' => 'Undangan',
            'status' => IncomingLetter::STATUS_TERCATAT,
        ]);
        $this->makeLetter($sekretaris, [
            'subject' => 'Surat Gamma', 'category' => 'Permohonan',
            'status' => IncomingLetter::STATUS_DITINDAKLANJUTI,
        ]);

        $index = fn (array $query) => $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.index', $query));

        $index(['status' => 'Ditindaklanjuti'])->assertSee('Surat Gamma')->assertDontSee('Surat Alfa');
        $index(['category' => 'Undangan'])->assertSee('Surat Alfa')->assertDontSee('Surat Gamma');
        $index(['q' => 'Alfa'])->assertSee('Surat Alfa')->assertDontSee('Surat Gamma');
    }

    public function test_detail_surat_dapat_dibuka_oleh_pengurus(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'), ['subject' => 'Perihal Detail']);

        foreach (['sekretaris', 'bidang_administrasi', 'ketua'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.show', $letter))
                ->assertOk()
                ->assertSee('Perihal Detail');
        }
    }

    // ----------------------------------------------------------- unduh file

    public function test_pengurus_dapat_mengunduh_pdf_tetapi_anggota_tidak(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'));

        foreach (['sekretaris', 'bidang_administrasi', 'ketua'] as $slug) {
            $response = $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.download', $letter))
                ->assertOk();

            $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));
        }

        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.surat-masuk.download', $letter))
            ->assertForbidden();
    }

    public function test_unduh_file_yang_bukan_pdf_atau_gambar_kembali_dengan_pesan_error(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);
        Storage::disk('local')->put($letter->file_path, 'bukan pdf dan bukan gambar');

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.download', $letter))
            ->assertRedirect(route('dokumen-aset.surat-masuk.show', $letter))
            ->assertSessionHasErrors('download');
    }

    // ---------------------------------------------------------- ubah status

    public function test_sekretaris_dapat_mengubah_status_sesuai_alur(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);
        $url = route('dokumen-aset.surat-masuk.update-status', $letter);

        $this->actingAs($sekretaris)->patch($url, ['status' => 'Ditindaklanjuti'])
            ->assertSessionHasNoErrors();
        $this->assertSame(IncomingLetter::STATUS_DITINDAKLANJUTI, $letter->refresh()->status);

        $this->actingAs($sekretaris)->patch($url, ['status' => 'Diarsipkan'])
            ->assertSessionHasNoErrors();

        $letter->refresh();
        $this->assertSame(IncomingLetter::STATUS_DIARSIPKAN, $letter->status);
        $this->assertSame($sekretaris->id, $letter->status_changed_by);
        $this->assertNotNull($letter->status_changed_at);

        // surat arsip dapat dipulihkan menjadi Tercatat
        $this->actingAs($sekretaris)->patch($url, ['status' => 'Tercatat'])
            ->assertSessionHasNoErrors();
        $this->assertSame(IncomingLetter::STATUS_TERCATAT, $letter->refresh()->status);
    }

    public function test_perubahan_status_di_luar_alur_ditolak(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris, ['status' => IncomingLetter::STATUS_DIARSIPKAN]);

        // Diarsipkan hanya boleh kembali ke Tercatat
        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Ditindaklanjuti'])
            ->assertSessionHasErrors('status');

        $this->assertSame(IncomingLetter::STATUS_DIARSIPKAN, $letter->refresh()->status);

        // Ditindaklanjuti tidak boleh kembali ke Tercatat
        $letter->update(['status' => IncomingLetter::STATUS_DITINDAKLANJUTI]);

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Tercatat'])
            ->assertSessionHasErrors('status');

        $this->assertSame(IncomingLetter::STATUS_DITINDAKLANJUTI, $letter->refresh()->status);
    }

    public function test_status_tidak_valid_ditolak(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);
        $url = route('dokumen-aset.surat-masuk.update-status', $letter);

        $this->actingAs($sekretaris)->patch($url, ['status' => 'Selesai Banget'])
            ->assertSessionHasErrors('status');

        // "Sudah Dihapus" bukan status surat masuk lagi
        $this->actingAs($sekretaris)->patch($url, ['status' => 'Sudah Dihapus'])
            ->assertSessionHasErrors('status');

        $this->assertSame(IncomingLetter::STATUS_TERCATAT, $letter->refresh()->status);
    }

    public function test_role_selain_sekretaris_tidak_dapat_mengubah_status(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'));

        foreach (['bidang_administrasi', 'ketua', 'anggota'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Diarsipkan'])
                ->assertForbidden();
        }

        $this->assertSame(IncomingLetter::STATUS_TERCATAT, $letter->refresh()->status);
    }

    // ------------------------------------------------------------ rekap

    public function test_rekap_hanya_dapat_dibuka_sekretaris_dan_bidang_administrasi(): void
    {
        foreach (['sekretaris', 'bidang_administrasi'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.rekap.index'))
                ->assertOk();
        }

        foreach (['ketua', 'anggota'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.rekap.index'))
                ->assertForbidden();
        }
    }

    public function test_rekap_default_memuat_semua_tahun_dan_semua_status(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, ['letter_number' => 'AAA-2024', 'received_date' => '2024-05-10']);
        $this->makeLetter($sekretaris, [
            'letter_number' => 'BBB-2025', 'received_date' => '2025-05-10',
            'status' => IncomingLetter::STATUS_DIARSIPKAN,
        ]);
        $this->makeLetter($sekretaris, [
            'letter_number' => 'CCC-2026', 'received_date' => '2026-05-10',
            'status' => IncomingLetter::STATUS_DITINDAKLANJUTI,
        ]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.index'))
            ->assertOk()
            ->assertSee('AAA-2024')
            ->assertSee('BBB-2025')
            ->assertSee('CCC-2026');
    }

    public function test_rekap_mengikuti_filter_status_kategori_tahun_dan_tanggal(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, [
            'letter_number' => 'AAA-001', 'category' => 'Undangan',
            'status' => IncomingLetter::STATUS_TERCATAT, 'received_date' => '2026-01-10',
        ]);
        $this->makeLetter($sekretaris, [
            'letter_number' => 'BBB-002', 'category' => 'Permohonan',
            'status' => IncomingLetter::STATUS_DIARSIPKAN, 'received_date' => '2025-02-10',
        ]);

        $rekap = fn (array $query = []) => $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.index', $query));

        $rekap(['status' => 'Diarsipkan'])->assertSee('BBB-002')->assertDontSee('AAA-001');
        $rekap(['category' => 'Undangan'])->assertSee('AAA-001')->assertDontSee('BBB-002');
        $rekap(['year' => 2026])->assertSee('AAA-001')->assertDontSee('BBB-002');
        $rekap(['date_from' => '2025-02-01', 'date_to' => '2025-02-28'])
            ->assertSee('BBB-002')->assertDontSee('AAA-001');
        $rekap(['date_from' => '2026-01-01'])->assertSee('AAA-001')->assertDontSee('BBB-002');
        $rekap(['date_to' => '2025-12-31'])->assertSee('BBB-002')->assertDontSee('AAA-001');
    }

    public function test_rekap_dapat_difilter_per_periode_kepengurusan(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $periodeLama = $this->makePeriod('Periode 2022-2024', '2022-01-01', '2024-12-31');
        $periodeBaru = $this->makePeriod('Periode 2025-2027', '2025-01-01', '2027-12-31', true);

        $this->makeLetter($sekretaris, ['letter_number' => 'LAMA-001', 'received_date' => '2023-06-01']);
        $this->makeLetter($sekretaris, ['letter_number' => 'BARU-001', 'received_date' => '2025-03-01']);
        $this->makeLetter($sekretaris, ['letter_number' => 'BARU-002', 'received_date' => '2027-12-31']);

        $rekap = fn (array $query = []) => $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.index', $query));

        $rekap(['period_id' => $periodeLama->id])
            ->assertSee('LAMA-001')->assertDontSee('BARU-001')->assertDontSee('BARU-002');

        $rekap(['period_id' => $periodeBaru->id])
            ->assertSee('BARU-001')->assertSee('BARU-002')->assertDontSee('LAMA-001');

        // semua periode
        $rekap()->assertSee('LAMA-001')->assertSee('BARU-001');

        // dropdown periode tersedia di halaman rekap
        $rekap()->assertSee('Periode 2022-2024')->assertSee('Periode 2025-2027');
    }

    public function test_rekap_menolak_filter_tidak_valid(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');

        // rentang tanggal terbalik
        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.index', [
                'date_from' => '2026-03-01', 'date_to' => '2026-01-01',
            ]))
            ->assertSessionHasErrors('date_to');

        // periode tidak ada
        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.index', ['period_id' => 9999]))
            ->assertSessionHasErrors('period_id');
    }

    // ------------------------------------------------------------ ekspor Excel

    public function test_ekspor_excel_hanya_untuk_sekretaris_dan_bidang_administrasi(): void
    {
        $this->makeLetter($this->userWithRole('sekretaris'));

        foreach (['sekretaris', 'bidang_administrasi'] as $slug) {
            $response = $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.rekap.excel'))
                ->assertOk();

            $this->assertStringContainsString(
                'spreadsheetml.sheet',
                $response->headers->get('Content-Type')
            );
            $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));
        }

        foreach (['ketua', 'anggota'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.rekap.excel'))
                ->assertForbidden();
        }
    }

    public function test_ekspor_excel_semua_data_membuat_satu_tab_per_tahun(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, ['letter_number' => 'A-2024', 'received_date' => '2024-05-10']);
        $this->makeLetter($sekretaris, ['letter_number' => 'B-2024', 'received_date' => '2024-06-10']);
        $this->makeLetter($sekretaris, [
            'letter_number' => 'C-2026', 'received_date' => '2026-05-10',
            'status' => IncomingLetter::STATUS_DIARSIPKAN,
        ]);

        $content = $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.excel'))
            ->assertOk()
            ->getContent();

        // tahun tanpa surat (2025) tidak dibuatkan tab bila tidak memilih periode
        $this->assertSame(['Tahun 2024', 'Tahun 2026'], $this->sheetNames($content));

        $tab2024 = $this->sheetText($content, 1);
        $this->assertStringContainsString('A-2024', $tab2024);
        $this->assertStringContainsString('B-2024', $tab2024);
        $this->assertStringNotContainsString('C-2026', $tab2024);

        $this->assertStringContainsString('C-2026', $this->sheetText($content, 2));
    }

    public function test_ekspor_excel_per_periode_membuat_tab_untuk_setiap_tahun_periode(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $periode = $this->makePeriod('Periode 2025-2027', '2025-01-01', '2027-12-31', true);

        $this->makeLetter($sekretaris, ['letter_number' => 'P-2025', 'received_date' => '2025-03-01']);
        $this->makeLetter($sekretaris, ['letter_number' => 'P-2027', 'received_date' => '2027-02-01']);
        $this->makeLetter($sekretaris, ['letter_number' => 'DI-LUAR', 'received_date' => '2023-02-01']);

        $content = $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.excel', ['period_id' => $periode->id]))
            ->assertOk()
            ->getContent();

        // 2026 tetap dibuat walau kosong, karena termasuk dalam periode
        $this->assertSame(
            ['Tahun 2025', 'Tahun 2026', 'Tahun 2027'],
            $this->sheetNames($content)
        );

        $this->assertStringContainsString('Periode 2025-2027', $this->sheetText($content, 1));
        $this->assertStringContainsString('P-2025', $this->sheetText($content, 1));
        $this->assertStringNotContainsString('P-2025', $this->sheetText($content, 3));
        $this->assertStringContainsString('P-2027', $this->sheetText($content, 3));
        $this->assertStringNotContainsString('DI-LUAR', $this->sheetText($content, 1));
    }

    public function test_ekspor_excel_dengan_filter_tahun_hanya_satu_tab(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $periode = $this->makePeriod('Periode 2025-2027', '2025-01-01', '2027-12-31', true);

        $this->makeLetter($sekretaris, ['letter_number' => 'P-2025', 'received_date' => '2025-03-01']);
        $this->makeLetter($sekretaris, ['letter_number' => 'P-2027', 'received_date' => '2027-02-01']);

        $content = $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.excel', [
                'period_id' => $periode->id,
                'year'      => 2027,
            ]))
            ->assertOk()
            ->getContent();

        $this->assertSame(['Tahun 2027'], $this->sheetNames($content));
        $this->assertStringContainsString('P-2027', $this->sheetText($content, 1));
    }

    public function test_ekspor_excel_mengikuti_filter_status_dan_rentang_tanggal(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, [
            'letter_number' => 'AAA-001', 'received_date' => '2026-01-10',
            'status' => IncomingLetter::STATUS_TERCATAT,
        ]);
        $this->makeLetter($sekretaris, [
            'letter_number' => 'BBB-002', 'received_date' => '2026-02-10',
            'status' => IncomingLetter::STATUS_DIARSIPKAN,
        ]);

        $content = $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.excel', [
                'status'    => 'Diarsipkan',
                'date_from' => '2026-02-01',
                'date_to'   => '2026-02-28',
            ]))
            ->assertOk()
            ->getContent();

        $text = $this->sheetText($content, 1);

        $this->assertStringContainsString('BBB-002', $text);
        $this->assertStringNotContainsString('AAA-001', $text);
        $this->assertStringContainsString('Dari Tanggal: 01/02/2026', $text);
        $this->assertStringContainsString('Sampai Tanggal: 28/02/2026', $text);
    }

    public function test_ekspor_excel_tanpa_data_tetap_menghasilkan_satu_tab(): void
    {
        $content = $this->actingAs($this->userWithRole('sekretaris'))
            ->get(route('dokumen-aset.surat-masuk.rekap.excel'))
            ->assertOk()
            ->getContent();

        $this->assertSame(['Rekap Surat Masuk'], $this->sheetNames($content));
        $this->assertStringContainsString(
            'Belum ada surat masuk',
            $this->sheetText($content, 1)
        );
    }
}