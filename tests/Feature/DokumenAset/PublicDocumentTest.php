<?php

namespace Tests\Feature\DokumenAset;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\DokumenAset\Models\Document;
use Modules\DokumenAset\Models\DocumentCategory;
use Tests\TestCase;

class PublicDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function makeDocument(array $override = []): Document {
        Storage::disk('local')->put('documents/contoh.pdf', 'isi dokumen');
        return Document::create(array_merge([
            'title'                => 'Dokumen Contoh',
            'type'                 => 'Pedoman',
            'document_category_id' => DocumentCategory::firstOrCreate(['name' => 'Kepengurusan'])->id,
            'file_path'            => 'documents/contoh.pdf',
            'original_name'        => 'contoh.pdf',
            'is_public'            => true,
            'status'               => Document::STATUS_TERCATAT,
            'uploaded_by'          => User::factory()->create()->id,
        ], $override));
    }

    public function test_tamu_dapat_membuka_daftar_dokumen_publik() {
        $this->makeDocument(['title' => 'Pedoman Organisasi Publik']);
        $this->get('/dokumen-publik')
            ->assertOk()
            ->assertSee('Pedoman Organisasi Publik');
    }

    public function test_daftar_publik_tidak_menampilkan_dokumen_privat() {
        $this->makeDocument(['title' => 'Rahasia Internal', 'is_public' => false]);
        $this->get('/dokumen-publik')
            ->assertOk()
            ->assertDontSee('Rahasia Internal');
    }

    public function test_daftar_publik_tidak_menampilkan_dokumen_arsip_walau_publik() {
        $this->makeDocument(['title' => 'Draf Lama', 'status' => Document::STATUS_DIARSIPKAN]);
        $this->get('/dokumen-publik')
            ->assertOk()
            ->assertDontSee('Draf Lama');
    }

    public function test_pencarian_judul_menyaring_daftar_publik() {
        $this->makeDocument(['title' => 'Peraturan Rumah Tangga']);
        $this->makeDocument(['title' => 'Laporan Keuangan']);
        $this->get('/dokumen-publik?q=Rumah')
            ->assertSee('Peraturan Rumah Tangga')
            ->assertDontSee('Laporan Keuangan');
    }

    public function test_tamu_dapat_melihat_file_dokumen_publik() {
        $document = $this->makeDocument();
        $response = $this->get("/dokumen-publik/{$document->id}/lihat");
        $response->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
    }

    public function test_file_dokumen_privat_tidak_dapat_dibuka_tamu() {
        $document = $this->makeDocument(['is_public' => false]);
        $this->get("/dokumen-publik/{$document->id}/lihat")->assertNotFound();
    }

    public function test_file_dokumen_arsip_tidak_dapat_dibuka_tamu_walau_publik() {
        $document = $this->makeDocument(['status' => Document::STATUS_DIARSIPKAN]);
        $this->get("/dokumen-publik/{$document->id}/lihat")->assertNotFound();
    }

    public function test_dokumen_yang_tidak_ada_menghasilkan_404() {
        $this->get('/dokumen-publik/99999/lihat')->assertNotFound();
    }
}
