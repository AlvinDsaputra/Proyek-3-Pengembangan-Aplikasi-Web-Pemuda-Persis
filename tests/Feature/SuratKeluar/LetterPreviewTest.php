<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\HijriMonthSeeder;
use Database\Seeders\LetterVariableSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\OrganizationProfile;
use Modules\SharedCore\Models\Role;
use Modules\SharedCore\Models\SignatureImage;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterNumberSequence;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Tests\Feature\SuratKeluar\Concerns\MakesDocxTemplates;
use Tests\TestCase;

class LetterPreviewTest extends TestCase
{
    use MakesDocxTemplates;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);
        $this->seed(LetterVariableSeeder::class);
        $this->seed(HijriMonthSeeder::class);
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $role = Role::where('slug', $slug)->firstOrFail();

        $user->roles()->attach($role->id, [
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    public function test_pratinjau_realtime_memperbarui_isi_dan_baris_baru_sesuai_template_docx_tanpa_menyimpan(): void
    {
        $sekretaris = $this->userWithRole('sekretaris', ['name' => 'Sekretaris Uji', 'npa' => '13.3639']);
        $this->userWithRole('ketua', ['name' => 'Ketua Uji', 'npa' => '09.2040']);

        $type = LetterType::create(['code' => 'C.3', 'name' => 'Edaran', 'is_active' => true]);
        $dest = LetterDestinationCode::create(['code' => 'JJ', 'name' => "Jajaran Jam'iyyah", 'is_active' => true]);

        $docx = $this->docxWithPlaceholders([
            'nomor_surat',
            'perihal',
            'kepada',
            'tanggal_hijriyah',
            'tanggal_masehi',
            'isi_surat',
            'ttd_ketua',
            'cap_organisasi',
            'ttd_sekretaris',
            'nama_ketua',
            'nama_sekretaris',
        ], 'edaran.docx');

        $storedPath = $docx->store('letter-templates', 'local');

        $template = LetterTemplate::create([
            'letter_type_id'    => $type->id,
            'name'              => 'Template Edaran Resmi',
            'file_path'         => $storedPath,
            'original_filename' => 'edaran.docx',
            'variables'         => ['nomor_surat', 'perihal', 'kepada', 'tanggal_hijriyah', 'tanggal_masehi', 'isi_surat', 'ttd_ketua', 'cap_organisasi', 'ttd_sekretaris', 'nama_ketua', 'nama_sekretaris'],
            'is_active'         => true,
        ]);

        // AC-24: Enter di isi_surat menghasilkan <br> di pratinjau tanpa menyimpan draf
        $response = $this->actingAs($sekretaris)
            ->postJson(route('surat-keluar.draf.preview-live'), [
                'letter_type_id'             => $type->id,
                'letter_destination_code_id' => $dest->id,
                'letter_template_id'         => $template->id,
                'letter_date'                => '2026-09-24',
                'subject'                    => 'Edaran Musyawarah Kerja',
                'recipient_name'             => 'Seluruh PC Kab. Bandung',
                'variables_data'             => [
                    'isi_surat' => "Paragraf pertama.\nBaris kedua setelah enter.",
                ],
            ]);

        $response->assertOk();
        $html = $response->json('html');

        $this->assertStringContainsString('DRAF', $html);
        $this->assertStringContainsString('(terbit saat disimpan)', $html);
        $this->assertStringContainsString('Edaran Musyawarah Kerja', $html);
        $this->assertStringContainsString('13 Rabiul Akhir 1448 H', $html);
        $this->assertStringContainsString('24 September 2026', $html);
        $this->assertStringContainsString("Paragraf pertama.<br>\nBaris kedua setelah enter.", $html);
        $this->assertStringContainsString('Ketua Uji', $html);
        $this->assertStringContainsString('Sekretaris Uji', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertSame(0, OutgoingLetter::count());
    }

    public function test_pratinjau_draf_belum_disimpan_tidak_memuat_ttd_cap_dan_tidak_memakai_nomor_urut(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $ketua = $this->userWithRole('ketua');

        OrganizationalPeriod::create([
            'name'       => '2025-2027',
            'start_date' => '2025-01-01',
            'end_date'   => '2027-12-31',
            'is_active'  => true,
        ]);

        OrganizationProfile::create([
            'org_name'   => 'PD Pemuda Persis Kab. Bandung',
            'stamp_path' => 'org/cap-resmi.png',
        ]);
        SignatureImage::create([
            'user_id'     => $ketua->id,
            'file_path'   => 'signatures/ketua.png',
            'is_active'   => true,
            'uploaded_at' => now(),
        ]);

        // AC-25 & BR-09: pratinjau manual tanpa menyimpan tidak boleh mengonsumsi nomor urut
        $response = $this->actingAs($sekretaris)
            ->postJson(route('surat-keluar.draf.preview-live'), [
                'letter_date'    => '2026-09-24',
                'subject'        => 'Surat Pemberitahuan',
                'recipient_name' => 'Ketua PC',
                'body'           => "Baris satu\nBaris dua",
            ]);

        $response->assertOk();
        $html = $response->json('html');

        $this->assertStringContainsString('DRAF', $html);
        $this->assertStringContainsString('(terbit saat disimpan)', $html);
        $this->assertStringContainsString("Baris satu<br>\nBaris dua", $html);
        $this->assertStringNotContainsString('ketua.png', $html);
        $this->assertStringNotContainsString('cap-resmi.png', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertSame(0, LetterNumberSequence::count());
    }

    public function test_ketua_pd_dapat_melihat_pratinjau_surat_menunggu_persetujuan_beserta_nomornya_dalam_mode_draf(): void
    {
        $sekretaris = $this->userWithRole('sekretaris', ['name' => 'Herman Sinar Masjati', 'npa' => '13.3639']);
        $ketua = $this->userWithRole('ketua', ['name' => 'Hanafi Anshory', 'npa' => '09.2040']);

        $period = OrganizationalPeriod::create([
            'name'       => '2025-2027',
            'start_date' => '2025-01-01',
            'end_date'   => '2027-12-31',
            'is_active'  => true,
        ]);
        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);
        $dest = LetterDestinationCode::create(['code' => 'JJ', 'name' => "Jajaran Jam'iyyah", 'is_active' => true]);

        $letter = OutgoingLetter::create([
            'organizational_period_id'   => $period->id,
            'letter_type_id'             => $type->id,
            'letter_destination_code_id' => $dest->id,
            'created_by'                 => $sekretaris->id,
            'sequence_number'            => 105,
            'letter_number'              => '105/I.2/JJ-C.6/IX/2026',
            'letter_date'                => '2026-09-24',
            'subject'                    => 'Undangan Tautsiqul Jamiyah',
            'recipient_name'             => 'Seluruh Ketua PC',
            'body'                       => 'Isi undangan resmi.',
            'status'                     => 'pending_approval',
            'submitted_at'               => now(),
        ]);

        // AC-26: Ketua PD melihat pratinjau surat pending_approval beserta nomor, bertanda DRAF, tanpa TTD & cap
        $res = $this->actingAs($ketua)
            ->getJson(route('surat-keluar.draf.preview', $letter));

        $res->assertOk();
        $html = $res->json('html');
        $this->assertStringContainsString('105/I.2/JJ-C.6/IX/2026', $html);
        $this->assertStringContainsString('DRAF', $html);
        $this->assertStringContainsString('Hanafi Anshory', $html);
        $this->assertStringContainsString('Herman Sinar Masjati', $html);
        $this->assertStringNotContainsString('<img', $html);

        // Panel pratinjau juga tampil di halaman detail surat untuk Ketua PD dan Sekretaris
        $this->actingAs($ketua)
            ->get(route('surat-keluar.draf.show', $letter))
            ->assertOk()
            ->assertSee('Pratinjau Surat')
            ->assertSee('105/I.2/JJ-C.6/IX/2026');
    }

    public function test_bidang_administrasi_admin_dan_anggota_ditolak_403_saat_akses_pratinjau(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $bidangAdmin = $this->userWithRole('bidang_administrasi');
        $superAdmin = $this->userWithRole('superadmin');
        $anggota = $this->userWithRole('anggota');

        $period = OrganizationalPeriod::create([
            'name'       => '2025-2027',
            'start_date' => '2025-01-01',
            'end_date'   => '2027-12-31',
            'is_active'  => true,
        ]);
        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);
        $dest = LetterDestinationCode::create(['code' => 'JJ', 'name' => "Jajaran Jam'iyyah", 'is_active' => true]);

        $letter = OutgoingLetter::create([
            'organizational_period_id'   => $period->id,
            'letter_type_id'             => $type->id,
            'letter_destination_code_id' => $dest->id,
            'created_by'                 => $sekretaris->id,
            'sequence_number'            => 1,
            'letter_number'              => '001/I.2/JJ-C.6/IX/2026',
            'letter_date'                => '2026-09-24',
            'subject'                    => 'Undangan',
            'recipient_name'             => 'PC',
            'body'                       => 'Isi.',
            'status'                     => 'draft',
        ]);

        // AC-27: Bidang Administrasi, Superadmin, dan Anggota ditolak 403 di kedua endpoint pratinjau
        foreach ([$bidangAdmin, $superAdmin, $anggota] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->postJson(route('surat-keluar.draf.preview-live'), ['subject' => 'Uji'])
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->getJson(route('surat-keluar.draf.preview', $letter))
                ->assertForbidden();
        }

        // Pada halaman detail draf, Bidang Administrasi tidak melihat panel Pratinjau Surat
        $this->actingAs($bidangAdmin)
            ->get(route('surat-keluar.draf.show', $letter))
            ->assertOk()
            ->assertDontSee('Pratinjau Surat');
    }

    public function test_pratinjau_merender_teks_arab_rtl_dan_gaya_dari_styles_xml(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');

        $sekretaris = $this->userWithRole('sekretaris');
        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);

        $relPath = 'letter-templates/arabic-style.docx';
        $fullPath = \Illuminate\Support\Facades\Storage::disk('local')->path($relPath);
        @mkdir(dirname($fullPath), 0777, true);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($fullPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="png" ContentType="image/png"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rIdImg1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/basmalah.png"/></Relationships>');
        $zip->addFromString('word/media/basmalah.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
        $zip->addFromString('word/styles.xml', '<?xml version="1.0" encoding="UTF-8"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:style w:type="paragraph" w:styleId="Heading1"><w:pPr><w:bidi/><w:spacing w:after="0"/><w:ind w:left="1721" w:right="1546"/><w:jc w:val="right"/></w:pPr><w:rPr><w:rFonts w:ascii="Calibri" w:cs="Calibri"/><w:sz w:val="40"/></w:rPr></w:style></w:styles>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"><w:body><w:tbl><w:tblPr><w:tblW w:w="8930" w:type="dxa"/><w:tblInd w:w="704" w:type="dxa"/></w:tblPr><w:tr><w:trPr><w:trHeight w:val="305"/></w:trPr><w:tc><w:p><w:r><w:t>Hari</w:t></w:r></w:p></w:tc></w:tr></w:tbl><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing><wp:inline><wp:extent cx="1779778" cy="361315"/><a:graphic><a:graphicData><a:blip r:embed="rIdImg1"/></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p><w:p><w:pPr><w:pStyle w:val="Heading1"/><w:ind w:left="625"/></w:pPr><w:r><w:rPr><w:szCs w:val="40"/><w:rtl/></w:rPr><w:t xml:space="preserve">الله يأخذ بأيدينا</w:t></w:r></w:p><w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:left="964" w:right="1185"/></w:sectPr></w:body></w:document>');
        $zip->close();

        $template = \Modules\SuratKeluar\Models\LetterTemplate::create([
            'letter_type_id'    => $type->id,
            'name'              => 'Template Arab',
            'file_path'         => $relPath,
            'original_filename' => 'arabic-style.docx',
            'variables'         => [],
            'is_active'         => true,
        ]);

        $res = $this->actingAs($sekretaris)
            ->postJson(route('surat-keluar.draf.preview-live'), [
                'letter_type_id'     => $type->id,
                'letter_template_id' => $template->id,
                'subject'            => 'Undangan',
            ]);

        $res->assertOk();
        $html = $res->json('html');

        $this->assertStringContainsString('الله يأخذ بأيدينا', $html);
        $this->assertStringContainsString('dir="rtl"', $html);
        $this->assertStringContainsString('text-align: right', $html);
        $this->assertStringContainsString('margin-right: 15.8%', $html);
        $this->assertStringContainsString('font-size: 20px', $html);
        $this->assertStringContainsString('Calibri', $html);
        $this->assertStringContainsString('height: 17px', $html);
        $this->assertStringContainsString('width: 91.5%', $html);
        $this->assertStringContainsString('margin: 8px 0 6px 7.2%', $html);
        $this->assertStringContainsString('width: 28.73%', $html);
        $this->assertStringContainsString('aspect-ratio: 11906 / 16838', $html);
    }
}
