<?php

namespace Tests\Feature\DokumenAset;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\IncomingLetter;
use Modules\SharedCore\Models\Role;
use Tests\TestCase;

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
        // Kalau muncul error soal period_id, tambahkan 'period_id' => <id periode> di sini.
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
        Storage::disk('local')->put('incoming-letters/contoh.pdf', 'isi surat');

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

    // ------------------------------------------------------------ permission

    public function test_superadmin_tidak_dapat_melihat_surat_masuk(): void
    {
        $this->actingAs($this->userWithRole('superadmin'))
            ->get(route('dokumen-aset.surat-masuk.index'))
            ->assertForbidden();
    }

    public function test_rekap_surat_masuk_hanya_untuk_sekretaris_dan_ketua(): void
    {
        $gate = fn (string $slug) => Gate::forUser($this->userWithRole($slug));

        $this->assertTrue($gate('sekretaris')->allows('report', IncomingLetter::class));
        $this->assertTrue($gate('ketua')->allows('report', IncomingLetter::class));
        $this->assertFalse($gate('bidang_administrasi')->allows('report', IncomingLetter::class)); // AC-15
        $this->assertFalse($gate('anggota')->allows('report', IncomingLetter::class));
    }

    // ------------------------------------------------------------ rekap (RPT-01)

    public function test_rekap_hanya_dapat_dibuka_sekretaris_dan_ketua(): void
    {
        foreach (['sekretaris', 'ketua'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.rekap.index'))
                ->assertOk();
        }

        // AC-15: Bid. Administrasi ditolak
        foreach (['bidang_administrasi', 'anggota'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.rekap.index'))
                ->assertForbidden();
        }
    }

    public function test_rekap_mengikuti_filter_dan_tidak_memuat_surat_dihapus(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, [
            'letter_number' => 'AAA-001', 'category' => 'Undangan',
            'status' => IncomingLetter::STATUS_TERCATAT, 'received_date' => '2026-01-10',
        ]);
        $this->makeLetter($sekretaris, [
            'letter_number' => 'BBB-002', 'category' => 'Permohonan',
            'status' => IncomingLetter::STATUS_DIARSIPKAN, 'received_date' => '2026-02-10',
        ]);
        $this->makeLetter($sekretaris, [
            'letter_number' => 'CCC-003', 'category' => 'Undangan',
            'status' => IncomingLetter::STATUS_DIHAPUS, 'received_date' => '2026-02-11',
        ]);

        $rekap = fn (array $query = []) => $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.index', $query));

        // tanpa filter: Sudah Dihapus tidak ikut (BR-04)
        $rekap()->assertSee('AAA-001')->assertSee('BBB-002')->assertDontSee('CCC-003');

        $rekap(['status' => 'Diarsipkan'])->assertSee('BBB-002')->assertDontSee('AAA-001');
        $rekap(['category' => 'Undangan'])->assertSee('AAA-001')->assertDontSee('BBB-002');
        $rekap(['date_from' => '2026-02-01', 'date_to' => '2026-02-28'])
            ->assertSee('BBB-002')->assertDontSee('AAA-001');
    }

    public function test_rekap_menolak_rentang_tanggal_terbalik(): void
    {
        $this->actingAs($this->userWithRole('sekretaris'))
            ->get(route('dokumen-aset.surat-masuk.rekap.index', [
                'date_from' => '2026-03-01', 'date_to' => '2026-01-01',
            ]))
            ->assertSessionHasErrors('date_to');
    }

    public function test_ekspor_pdf_rekap(): void
    {
        if (! class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $this->markTestSkipped('barryvdh/laravel-dompdf belum terpasang.');
        }

        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris);

        $response = $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.rekap.pdf', ['status' => 'Tercatat']));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('Content-Type'));

        $this->actingAs($this->userWithRole('bidang_administrasi'))
            ->get(route('dokumen-aset.surat-masuk.rekap.pdf'))
            ->assertForbidden();
    }

    // ------------------------------------------------------------ catat surat

    public function test_sekretaris_dapat_mencatat_surat_masuk(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');

        $response = $this->actingAs($sekretaris)
            ->post(route('dokumen-aset.surat-masuk.store'), $this->payload());

        $response->assertRedirect(route('dokumen-aset.surat-masuk.index'));
        $response->assertSessionHasNoErrors();

        $letter = IncomingLetter::firstOrFail();
        $this->assertSame('001/PD/XII/2026', $letter->letter_number);
        $this->assertSame(IncomingLetter::STATUS_TERCATAT, $letter->status);
        $this->assertSame($sekretaris->id, $letter->uploaded_by);

        Storage::disk('local')->assertExists($letter->file_path);
        $this->assertDatabaseHas('incoming_letter_histories', [
            'incoming_letter_id' => $letter->id,
            'user_id'            => $sekretaris->id,
            'action'             => 'created',
        ]);
    }

    public function test_bid_administrasi_tidak_dapat_mencatat_surat_masuk(): void
    {
        $admin = $this->userWithRole('bidang_administrasi');

        $this->actingAs($admin)
            ->get(route('dokumen-aset.surat-masuk.create'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('dokumen-aset.surat-masuk.store'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('incoming_letters', 0);
    }

    public function test_ketua_tidak_dapat_mencatat_surat_masuk(): void
    {
        $ketua = $this->userWithRole('ketua');

        $this->actingAs($ketua)
            ->post(route('dokumen-aset.surat-masuk.store'), $this->payload())
            ->assertForbidden();

        $this->assertDatabaseCount('incoming_letters', 0);
    }

    public function test_pencatatan_ditolak_jika_input_tidak_valid(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->actingAs($sekretaris);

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

    // ------------------------------------------------------------ lihat surat

    public function test_tiga_role_pengurus_dapat_melihat_daftar_surat_masuk(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, ['subject' => 'Surat Contoh Terlihat']);

        foreach (['sekretaris', 'bidang_administrasi', 'ketua'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->get(route('dokumen-aset.surat-masuk.index'))
                ->assertOk()
                ->assertSee('Surat Contoh Terlihat');
        }
    }

    public function test_anggota_tidak_dapat_melihat_surat_masuk(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);
        $anggota = $this->userWithRole('anggota');

        $this->actingAs($anggota)
            ->get(route('dokumen-aset.surat-masuk.index'))
            ->assertForbidden();

        $this->actingAs($anggota)
            ->get(route('dokumen-aset.surat-masuk.show', $letter))
            ->assertForbidden();
    }

    public function test_pengunjung_tanpa_login_diarahkan_ke_login(): void
    {
        $this->get(route('dokumen-aset.surat-masuk.index'))
            ->assertRedirect(route('login'));
    }

    public function test_surat_sudah_dihapus_tidak_tampil_dan_tidak_dapat_dibuka(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris, [
            'subject' => 'Surat Yang Dihapus',
            'status'  => IncomingLetter::STATUS_DIHAPUS,
        ]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.index'))
            ->assertOk()
            ->assertDontSee('Surat Yang Dihapus');

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.show', $letter))
            ->assertNotFound();

        // datanya tetap tersimpan (BR-04)
        $this->assertDatabaseHas('incoming_letters', ['id' => $letter->id]);
    }

    public function test_filter_status_dan_pencarian_pada_daftar(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeLetter($sekretaris, ['subject' => 'Surat Alfa', 'status' => IncomingLetter::STATUS_TERCATAT]);
        $this->makeLetter($sekretaris, ['subject' => 'Surat Beta', 'status' => IncomingLetter::STATUS_DIARSIPKAN]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.index', ['status' => 'Diarsipkan']))
            ->assertSee('Surat Beta')
            ->assertDontSee('Surat Alfa');

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.surat-masuk.index', ['q' => 'Alfa']))
            ->assertSee('Surat Alfa')
            ->assertDontSee('Surat Beta');
    }

    // ----------------------------------------------------------- unduh file

    public function test_ketua_dapat_mengunduh_file_surat_tetapi_anggota_tidak(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'));

        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('dokumen-aset.surat-masuk.download', $letter))
            ->assertOk();

        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.surat-masuk.download', $letter))
            ->assertForbidden();
    }

    // ---------------------------------------------------------- ubah status

    public function test_sekretaris_dapat_mengubah_status_dan_tercatat_di_riwayat(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Diarsipkan'])
            ->assertSessionHasNoErrors();

        $letter->refresh();
        $this->assertSame(IncomingLetter::STATUS_DIARSIPKAN, $letter->status);
        $this->assertSame($sekretaris->id, $letter->status_changed_by);
        $this->assertNotNull($letter->status_changed_at);

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Ditindaklanjuti']);

        $this->assertSame(IncomingLetter::STATUS_DITINDAKLANJUTI, $letter->refresh()->status);
        $this->assertDatabaseCount('incoming_letter_histories', 2);
        $this->assertDatabaseHas('incoming_letter_histories', [
            'incoming_letter_id' => $letter->id,
            'user_id'            => $sekretaris->id,
            'action'             => 'status_updated',
        ]);
    }

    public function test_bid_administrasi_dan_ketua_tidak_dapat_mengubah_status(): void
    {
        $letter = $this->makeLetter($this->userWithRole('sekretaris'));

        foreach (['bidang_administrasi', 'ketua'] as $slug) {
            $this->actingAs($this->userWithRole($slug))
                ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Diarsipkan'])
                ->assertForbidden();
        }

        $this->assertSame(IncomingLetter::STATUS_TERCATAT, $letter->refresh()->status);
    }

    public function test_status_tidak_valid_ditolak(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris);

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Selesai Banget'])
            ->assertSessionHasErrors('status');

        // "Sudah Dihapus" tidak boleh diset lewat form status
        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Sudah Dihapus'])
            ->assertSessionHasErrors('status');

        $this->assertSame(IncomingLetter::STATUS_TERCATAT, $letter->refresh()->status);
    }

    public function test_status_surat_yang_sudah_dihapus_tidak_dapat_diubah(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $letter = $this->makeLetter($sekretaris, ['status' => IncomingLetter::STATUS_DIHAPUS]);

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.surat-masuk.update-status', $letter), ['status' => 'Diarsipkan'])
            ->assertForbidden();

        $this->assertSame(IncomingLetter::STATUS_DIHAPUS, $letter->refresh()->status);
    }
}