<?php

namespace Tests\Feature\DokumenAset;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\DocumentCategory;
use Modules\SharedCore\Models\Role;
use Tests\TestCase;
use ZipArchive;

class DocumentReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $roleSlug): User
    {
        $user = User::factory()->create();
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user->roles()->attach($role->id, [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function category(string $name = 'Kepengurusan'): DocumentCategory
    {
        return DocumentCategory::firstOrCreate(['name' => $name]);
    }

    private function makeDocument(User $uploader, array $override = []): Document
    {
        Storage::disk('local')->put('documents/contoh.pdf', 'isi dokumen');

        return Document::create(array_merge([
            'title'                => 'Dokumen Contoh',
            'type'                 => 'Pedoman',
            'document_category_id' => $this->category()->id,
            'file_path'            => 'documents/contoh.pdf',
            'original_name'        => 'contoh.pdf',
            'is_public'            => false,
            'status'               => Document::STATUS_TERCATAT,
            'uploaded_by'          => $uploader->id,
        ], $override));
    }

    /** Baca isi sheet1.xml dari berkas xlsx hasil ekspor. */
    private function sheetXml(string $binary): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'tes_xlsx_');
        file_put_contents($tmp, $binary);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmp) === true, 'Hasil ekspor bukan berkas ZIP/XLSX yang valid.');
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertNotFalse($xml, 'sheet1.xml tidak ada di dalam berkas xlsx.');

        return $xml;
    }

    public function test_pengurus_dan_ketua_dapat_membuka_rekap()
    {
        foreach (['sekretaris', 'bidang_administrasi', 'ketua'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('dokumen-aset.dokumen.rekap.index'))
                ->assertOk();
        }
    }

    public function test_superadmin_tidak_dapat_membuka_rekap()
    {
        $this->actingAs($this->userWithRole('superadmin'))
            ->get(route('dokumen-aset.dokumen.rekap.index'))
            ->assertForbidden();
    }
    
    public function test_anggota_tidak_dapat_membuka_rekap()
    {
        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.dokumen.rekap.index'))
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login()
    {
        $this->get(route('dokumen-aset.dokumen.rekap.index'))
            ->assertRedirect(route('login'));
    }

    public function test_rekap_memuat_dokumen_privat_dan_arsip()
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Publik Aktif', 'is_public' => true]);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Privat Aktif']);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Sudah Arsip', 'status' => Document::STATUS_DIARSIPKAN]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.index'))
            ->assertOk()
            ->assertSee('Dokumen Publik Aktif')
            ->assertSee('Dokumen Privat Aktif')
            ->assertSee('Dokumen Sudah Arsip');
    }

    public function test_filter_status_diarsipkan_hanya_menampilkan_arsip()
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Aktif Biasa']);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Diarsipkan', 'status' => Document::STATUS_DIARSIPKAN]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.index', ['status' => Document::STATUS_DIARSIPKAN]))
            ->assertOk()
            ->assertSee('Dokumen Diarsipkan')
            ->assertDontSee('Dokumen Aktif Biasa');
    }

    public function test_filter_akses_publik_menyaring_dokumen_privat()
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Terbuka', 'is_public' => true]);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Tertutup', 'is_public' => false]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.index', ['access' => 'publik']))
            ->assertSee('Dokumen Terbuka')
            ->assertDontSee('Dokumen Tertutup');
    }

    public function test_filter_tipe_dan_kategori_menyaring_daftar()
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $keuangan = $this->category('Keuangan');
        $this->makeDocument($sekretaris, ['title' => 'Pedoman Umum', 'type' => 'Pedoman']);
        $this->makeDocument($sekretaris, [
            'title' => 'Peraturan Keuangan',
            'type' => 'Peraturan',
            'document_category_id' => $keuangan->id,
        ]);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.index', ['type' => 'Peraturan']))
            ->assertSee('Peraturan Keuangan')
            ->assertDontSee('Pedoman Umum');

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.index', ['category' => $keuangan->id]))
            ->assertSee('Peraturan Keuangan')
            ->assertDontSee('Pedoman Umum');
    }

    public function test_periode_tanpa_data_menampilkan_pesan_kosong()
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Hari Ini']);

        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.index', ['date_from' => now()->addDay()->toDateString()]))
            ->assertOk()
            ->assertDontSee('Dokumen Hari Ini')
            ->assertSee('Tidak ada dokumen yang sesuai filter.');
    }

    public function test_tanggal_akhir_sebelum_tanggal_awal_ditolak()
    {
        $this->actingAs($this->userWithRole('sekretaris'))
            ->get(route('dokumen-aset.dokumen.rekap.index', [
                'date_from' => '2026-12-20',
                'date_to'   => '2026-12-01',
            ]))
            ->assertSessionHasErrors('date_to');
    }

    public function test_ekspor_excel_menghasilkan_berkas_xlsx_berisi_data()
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Pedoman Untuk Ekspor']);

        $response = $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.excel'));

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition'));

        $xml = $this->sheetXml($response->getContent());
        $this->assertStringContainsString('REKAPITULASI DOKUMEN', $xml);
        $this->assertStringContainsString('Pedoman Untuk Ekspor', $xml);
    }

    public function test_ekspor_excel_mengikuti_filter()
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Terbuka Ekspor', 'is_public' => true]);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Tertutup Ekspor', 'is_public' => false]);

        $response = $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.rekap.excel', ['access' => 'publik']));

        $xml = $this->sheetXml($response->getContent());
        $this->assertStringContainsString('Dokumen Terbuka Ekspor', $xml);
        $this->assertStringNotContainsString('Dokumen Tertutup Ekspor', $xml);
    }

    public function test_anggota_tidak_dapat_mengekspor_rekap()
    {
        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.dokumen.rekap.excel'))
            ->assertForbidden();
    }
}