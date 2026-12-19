<?php

namespace Tests\Feature\DokumenAset;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\DocumentCategory;
use Modules\SharedCore\Models\Role;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void {
        parent::setUp();

        $this->withoutVite();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $roleSlug): User {
        $user = User::factory()->create();
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user->roles()->attach($role->id, [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);
        return $user;
    }

    private function category(string $name = 'Kepengurusan'): DocumentCategory {
        return DocumentCategory::firstOrCreate(['name' => $name]);
    }

    private function payload(array $override = []): array {
        return array_merge([
            'title'                => 'Pedoman Organisasi',
            'type'                 => 'Pedoman',
            'document_category_id' => $this->category()->id,
            'file'                 => UploadedFile::fake()->create('pedoman.pdf', 100, 'application/pdf'),
        ], $override);
    }

    private function makeDocument(User $uploader, array $override = []): Document {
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

    private function updatePayload(array $override = []): array {
        return array_merge([
            'title'                => 'Judul Diperbarui',
            'type'                 => 'Peraturan',
            'document_category_id' => $this->category()->id,
        ], $override);
    }

    public function test_sekretaris_dan_bid_administrasi_dapat_mengunggah_dokumen(): void {
        foreach (['sekretaris', 'bidang_administrasi'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->post(route('dokumen-aset.dokumen.store'), $this->payload(['title' => "Dokumen {$role}"]))
                ->assertRedirect(route('dokumen-aset.dokumen.index'));

            $document = Document::where('title', "Dokumen {$role}")->firstOrFail();

            $this->assertFalse($document->is_public, 'Dokumen baru harus Privat.');
            $this->assertSame(Document::STATUS_TERCATAT, $document->status);
            $this->assertSame($user->id, (int) $document->uploaded_by);
            Storage::disk('local')->assertExists($document->file_path);
        }
    }

    public function test_ketua_dan_anggota_tidak_dapat_mengunggah_dokumen(): void {
        foreach (['ketua', 'anggota'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->post(route('dokumen-aset.dokumen.store'), $this->payload())
                ->assertForbidden();
        }
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_unggah_ditolak_jika_input_tidak_valid(): void {
        $this->actingAs($this->userWithRole('sekretaris'))
            ->post(route('dokumen-aset.dokumen.store'), $this->payload([
                'title'                => '',
                'type'                 => 'Bebas',
                'document_category_id' => 9999,
                'file'                 => UploadedFile::fake()->create('virus.exe', 10),
            ]))
            ->assertSessionHasErrors(['title', 'type', 'document_category_id', 'file']);
        $this->assertDatabaseCount('documents', 0);
    }

    public function test_pengguna_belum_login_diarahkan_ke_login(): void {
        $this->get(route('dokumen-aset.dokumen.index'))->assertRedirect(route('login'));
        $this->post(route('dokumen-aset.dokumen.store'), $this->payload())->assertRedirect(route('login'));
    }

    public function test_anggota_hanya_melihat_dokumen_publik(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Publik Terbuka', 'is_public' => true]);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Privat Rahasia', 'is_public' => false]);
        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.dokumen.index'))
            ->assertOk()
            ->assertSee('Dokumen Publik Terbuka')
            ->assertDontSee('Dokumen Privat Rahasia');
    }

    public function test_pengurus_melihat_semua_dokumen_aktif_tetapi_tidak_yang_diarsipkan(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Publik Terbuka', 'is_public' => true]);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Privat Rahasia', 'is_public' => false]);
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Sudah Diarsipkan', 'status' => Document::STATUS_DIARSIPKAN]);

        foreach (['sekretaris', 'bidang_administrasi', 'ketua'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('dokumen-aset.dokumen.index'))
                ->assertOk()
                ->assertSee('Dokumen Publik Terbuka')
                ->assertSee('Dokumen Privat Rahasia')
                ->assertDontSee('Dokumen Sudah Diarsipkan');
        }
    }

    public function test_arsip_hanya_dapat_dilihat_pengurus_lewat_filter(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $this->makeDocument($sekretaris, ['title' => 'Dokumen Masih Aktif']);
        $this->makeDocument($sekretaris, [
            'title'     => 'Dokumen Arsip Lama',
            'is_public' => true,
            'status'    => Document::STATUS_DIARSIPKAN,
        ]);
        $this->actingAs($sekretaris)
            ->get(route('dokumen-aset.dokumen.index', ['arsip' => 1]))
            ->assertOk()
            ->assertSee('Dokumen Arsip Lama')
            ->assertDontSee('Dokumen Masih Aktif');
        // Anggota tidak dapat melihat arsip, walaupun dokumennya publik
        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.dokumen.index', ['arsip' => 1]))
            ->assertOk()
            ->assertDontSee('Dokumen Arsip Lama');
    }
    
    public function test_pencarian_dan_filter_daftar_dokumen(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $keuangan = $this->category('Keuangan');

        $this->makeDocument($sekretaris, ['title' => 'Anggaran Tahunan', 'type' => 'Lainnya', 'document_category_id' => $keuangan->id]);
        $this->makeDocument($sekretaris, ['title' => 'Pedoman Kaderisasi', 'type' => 'Pedoman']);
        $this->actingAs($sekretaris);
        $this->get(route('dokumen-aset.dokumen.index', ['q' => 'Anggaran']))
            ->assertSee('Anggaran Tahunan')->assertDontSee('Pedoman Kaderisasi');
        $this->get(route('dokumen-aset.dokumen.index', ['type' => 'Pedoman']))
            ->assertSee('Pedoman Kaderisasi')->assertDontSee('Anggaran Tahunan');
        $this->get(route('dokumen-aset.dokumen.index', ['category' => $keuangan->id]))
            ->assertSee('Anggaran Tahunan')->assertDontSee('Pedoman Kaderisasi');
    }

    public function test_unduh_dokumen_privat_hanya_untuk_pengurus(): void {
        $document = $this->makeDocument($this->userWithRole('sekretaris'), ['is_public' => false]);

        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.dokumen.download', $document))
            ->assertForbidden();
        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('dokumen-aset.dokumen.download', $document))
            ->assertOk();
    }

    public function test_anggota_dapat_mengunduh_dokumen_publik(): void {
        $document = $this->makeDocument($this->userWithRole('sekretaris'), ['is_public' => true]);

        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.dokumen.download', $document))
            ->assertOk();
    }

    public function test_dokumen_arsip_dapat_diunduh_pengurus_tetapi_tidak_anggota(): void {
        $document = $this->makeDocument($this->userWithRole('sekretaris'), [
            'is_public' => true,
            'status'    => Document::STATUS_DIARSIPKAN,
        ]);
        $this->actingAs($this->userWithRole('ketua'))
            ->get(route('dokumen-aset.dokumen.download', $document))
            ->assertOk();
        $this->actingAs($this->userWithRole('anggota'))
            ->get(route('dokumen-aset.dokumen.download', $document))
            ->assertNotFound();
    }

    public function test_pengunggah_dapat_membuka_dan_mengubah_dokumennya(): void {
        foreach (['sekretaris', 'bidang_administrasi'] as $role) {
            $user = $this->userWithRole($role);
            $document = $this->makeDocument($user);

            $this->actingAs($user)
                ->get(route('dokumen-aset.dokumen.edit', $document))
                ->assertOk();
            $this->actingAs($user)
                ->put(route('dokumen-aset.dokumen.update', $document), $this->updatePayload())
                ->assertRedirect(route('dokumen-aset.dokumen.index'));

            $document->refresh();
            $this->assertSame('Judul Diperbarui', $document->title);
            $this->assertSame('Peraturan', $document->type);
        }
    }

    public function test_tidak_dapat_mengubah_dokumen_milik_pengunggah_lain(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $bidangAdmin = $this->userWithRole('bidang_administrasi');

        $milikSekretaris = $this->makeDocument($sekretaris, ['title' => 'Milik Sekretaris']);
        $milikBidang = $this->makeDocument($bidangAdmin, ['title' => 'Milik Bidang']);

        $this->actingAs($bidangAdmin)
            ->get(route('dokumen-aset.dokumen.edit', $milikSekretaris))->assertForbidden();
        $this->actingAs($bidangAdmin)
            ->put(route('dokumen-aset.dokumen.update', $milikSekretaris), $this->updatePayload())->assertForbidden();

        $this->actingAs($sekretaris)
            ->put(route('dokumen-aset.dokumen.update', $milikBidang), $this->updatePayload())->assertForbidden();

        $this->assertSame('Milik Sekretaris', $milikSekretaris->fresh()->title);
        $this->assertSame('Milik Bidang', $milikBidang->fresh()->title);
    }

    public function test_ketua_dan_anggota_tidak_dapat_mengubah_atau_mengarsipkan_dokumen(): void {
        $document = $this->makeDocument($this->userWithRole('sekretaris'));

        foreach (['ketua', 'anggota'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->put(route('dokumen-aset.dokumen.update', $document), $this->updatePayload())->assertForbidden();
            $this->actingAs($user)
                ->patch(route('dokumen-aset.dokumen.archive', $document))->assertForbidden();
        }
        $this->assertSame(Document::STATUS_TERCATAT, $document->fresh()->status);
    }

    public function test_ubah_ditolak_jika_input_tidak_valid(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $document = $this->makeDocument($sekretaris);

        $this->actingAs($sekretaris)
            ->put(route('dokumen-aset.dokumen.update', $document), $this->updatePayload([
                'title' => '',
                'type'  => 'Bebas',
            ]))
            ->assertSessionHasErrors(['title', 'type']);
    }

    public function test_arsipkan_mengubah_status_tanpa_menghapus_file_lalu_dapat_dipulihkan(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $document = $this->makeDocument($sekretaris, ['title' => 'Akan Diarsipkan']);

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.dokumen.archive', $document))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Document::STATUS_DIARSIPKAN, $document->fresh()->status);
        $this->assertDatabaseHas('documents', ['id' => $document->id]);
        Storage::disk('local')->assertExists($document->file_path);
        $this->get(route('dokumen-aset.dokumen.index'))->assertDontSee('Akan Diarsipkan');

        $this->patch(route('dokumen-aset.dokumen.restore', $document))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(Document::STATUS_TERCATAT, $document->fresh()->status);
        $this->get(route('dokumen-aset.dokumen.index'))->assertSee('Akan Diarsipkan');
    }

    public function test_dokumen_arsip_tidak_dapat_diubah_atau_diarsipkan_lagi_dan_dokumen_aktif_tidak_dapat_dipulihkan(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $arsip = $this->makeDocument($sekretaris, ['status' => Document::STATUS_DIARSIPKAN]);
        $aktif = $this->makeDocument($sekretaris);

        $this->actingAs($sekretaris)
            ->put(route('dokumen-aset.dokumen.update', $arsip), $this->updatePayload())->assertForbidden();
        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.dokumen.archive', $arsip))->assertForbidden();
        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.dokumen.restore', $aktif))->assertForbidden();
    }

    public function test_hanya_pengunggah_yang_dapat_mengarsipkan_dan_memulihkan(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $bidangAdmin = $this->userWithRole('bidang_administrasi');

        $aktif = $this->makeDocument($sekretaris, ['title' => 'Milik Sekretaris Aktif']);
        $arsip = $this->makeDocument($sekretaris, [
            'title'  => 'Milik Sekretaris Arsip',
            'status' => Document::STATUS_DIARSIPKAN,
        ]);

        $this->actingAs($bidangAdmin)
            ->patch(route('dokumen-aset.dokumen.archive', $aktif))->assertForbidden();
        $this->actingAs($bidangAdmin)
            ->patch(route('dokumen-aset.dokumen.restore', $arsip))->assertForbidden();

        $this->assertSame(Document::STATUS_TERCATAT, $aktif->fresh()->status);
        $this->assertSame(Document::STATUS_DIARSIPKAN, $arsip->fresh()->status);
    }

    public function test_sekretaris_dapat_mengatur_akses_dokumen_siapa_pun(): void {
        $bidangAdmin = $this->userWithRole('bidang_administrasi');
        $document = $this->makeDocument($bidangAdmin, ['is_public' => false]);

        $this->actingAs($this->userWithRole('sekretaris'))
            ->patch(route('dokumen-aset.dokumen.visibility', $document), ['is_public' => 1])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($document->fresh()->is_public);

        $this->actingAs($this->userWithRole('sekretaris'))
            ->patch(route('dokumen-aset.dokumen.visibility', $document), ['is_public' => 0])
            ->assertRedirect();

        $this->assertFalse($document->fresh()->is_public);
    }

    public function test_selain_sekretaris_tidak_dapat_mengatur_akses_dokumen(): void {
        $bidangAdmin = $this->userWithRole('bidang_administrasi');
        $document = $this->makeDocument($bidangAdmin, ['is_public' => false]);

        foreach (['bidang_administrasi', 'ketua', 'anggota'] as $role) {
            $this->actingAs($role === 'bidang_administrasi' ? $bidangAdmin : $this->userWithRole($role))
                ->patch(route('dokumen-aset.dokumen.visibility', $document), ['is_public' => 1])
                ->assertForbidden();
        }
        $this->assertFalse($document->fresh()->is_public);
    }

    public function test_pengaturan_akses_menolak_nilai_tidak_valid_dan_dokumen_diarsipkan(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $document = $this->makeDocument($sekretaris);
        $arsip = $this->makeDocument($sekretaris, ['status' => Document::STATUS_DIARSIPKAN]);

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.dokumen.visibility', $document), ['is_public' => 'abc'])
            ->assertSessionHasErrors('is_public');

        $this->actingAs($sekretaris)
            ->patch(route('dokumen-aset.dokumen.visibility', $arsip), ['is_public' => 1])
            ->assertForbidden();
    }

    public function test_pengurus_berwenang_dapat_menambah_dan_mengubah_kategori(): void {
        foreach (['sekretaris', 'bidang_administrasi'] as $role) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)
                ->post(route('dokumen-aset.kategori.store'), ['name' => "Kategori {$role}"])
                ->assertRedirect();

            $kategori = DocumentCategory::where('name', "Kategori {$role}")->firstOrFail();

            $this->actingAs($user)
                ->put(route('dokumen-aset.kategori.update', $kategori), ['name' => "Baru {$role}"])
                ->assertRedirect();

            $this->assertDatabaseHas('document_categories', ['id' => $kategori->id, 'name' => "Baru {$role}"]);
        }
    }

    public function test_nama_kategori_kembar_ditolak(): void {
        $this->category('Keuangan');

        $this->actingAs($this->userWithRole('sekretaris'))
            ->post(route('dokumen-aset.kategori.store'), ['name' => 'Keuangan'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, DocumentCategory::where('name', 'Keuangan')->count());
    }

    public function test_kategori_yang_dipakai_dokumen_tidak_dapat_dihapus(): void {
        $sekretaris = $this->userWithRole('sekretaris');
        $dipakai = $this->category('Dipakai');
        $kosong = $this->category('Kosong');
        $this->makeDocument($sekretaris, ['document_category_id' => $dipakai->id]);

        $this->actingAs($sekretaris)->delete(route('dokumen-aset.kategori.destroy', $dipakai));
        $this->actingAs($sekretaris)->delete(route('dokumen-aset.kategori.destroy', $kosong));

        $this->assertDatabaseHas('document_categories', ['id' => $dipakai->id]);
        $this->assertDatabaseMissing('document_categories', ['id' => $kosong->id]);
    }

    public function test_ketua_dan_anggota_tidak_dapat_mengelola_kategori(): void {
        foreach (['ketua', 'anggota'] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get(route('dokumen-aset.kategori.index'))->assertForbidden();
            $this->actingAs($this->userWithRole($role))
                ->post(route('dokumen-aset.kategori.store'), ['name' => 'Tidak Boleh'])->assertForbidden();
        }
        $this->assertDatabaseMissing('document_categories', ['name' => 'Tidak Boleh']);
    }
}
