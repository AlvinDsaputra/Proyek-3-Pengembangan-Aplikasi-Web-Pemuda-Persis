<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\OrganizationalPeriodSeeder;
use Database\Seeders\ProvincialBranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\OrganizationProfile;
use Modules\SharedCore\Models\Role;
use Modules\SharedCore\Models\SignatureImage;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Services\ArabicPdfShaper;
use Modules\SuratKeluar\Services\LetterPdfService;
use Tests\TestCase;

class LetterPdfTest extends TestCase
{
    use RefreshDatabase;

    private const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProvincialBranchSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(OrganizationalPeriodSeeder::class);
    }

    private function userWithRole(string $roleSlug, array $attrs = []): User
    {
        $user = User::factory()->create(array_merge(['is_active' => true], $attrs));
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user->roles()->attach($role->id, [
            'period_id'   => OrganizationalPeriod::active()?->id,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function createLetter(User $sekretaris, ?User $ketua, string $status, ?LetterTemplate $template = null, int $sequence = 105): OutgoingLetter
    {
        $period = OrganizationalPeriod::active() ?? OrganizationalPeriod::create([
            'name'       => '2025-2027',
            'start_date' => '2025-01-01',
            'end_date'   => '2027-12-31',
            'is_active'  => true,
        ]);

        $type = LetterType::firstOrCreate(['code' => 'C.6'], ['name' => 'Undangan', 'is_active' => true]);
        $dest = LetterDestinationCode::firstOrCreate(['code' => 'JJ'], ['name' => "Jajaran Jam'iyyah", 'is_active' => true]);
        $padded = str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);

        return OutgoingLetter::create([
            'organizational_period_id'   => $period->id,
            'letter_type_id'             => $type->id,
            'letter_destination_code_id' => $dest->id,
            'letter_template_id'         => $template?->id,
            'created_by'                 => $sekretaris->id,
            'approved_by'                => $status === 'approved' ? $ketua?->id : null,
            'sequence_number'            => $sequence,
            'letter_number'              => "{$padded}/I.2/JJ-C.6/IX/2026",
            'letter_date'                => '2026-09-24',
            'subject'                    => 'Undangan Tautsiqul Jamiyah',
            'recipient_name'             => 'Seluruh Ketua PC Pemuda Persis',
            'attachment'                 => '1 Lembar',
            'body'                       => 'Dengan ini kami mengundang seluruh ketua PC.',
            'status'                     => $status,
            'submitted_at'               => now()->subHour(),
            'approved_at'                => $status === 'approved' ? now() : null,
        ]);
    }

    private function seedSignaturesAndStamp(User $ketua, User $sekretaris): void
    {
        $png = base64_decode(self::TINY_PNG_BASE64);

        Storage::disk('local')->put('signatures/ketua.png', $png);
        Storage::disk('local')->put('signatures/sekretaris.png', $png);
        Storage::disk('local')->put('organization/stamp.png', $png);

        SignatureImage::create([
            'user_id'     => $ketua->id,
            'file_path'   => 'signatures/ketua.png',
            'is_active'   => true,
            'uploaded_at' => now(),
        ]);

        SignatureImage::create([
            'user_id'     => $sekretaris->id,
            'file_path'   => 'signatures/sekretaris.png',
            'is_active'   => true,
            'uploaded_at' => now(),
        ]);

        $profile = OrganizationProfile::current();
        if ($profile) {
            $profile->update(['stamp_path' => 'organization/stamp.png']);
        } else {
            OrganizationProfile::create([
                'org_name'   => 'PD Pemuda Persis Kabupaten Bandung',
                'address'    => 'Jl. Raya Banjaran, Blk Pesantren Persis 3 Pameungpeuk',
                'email'      => 'pdpemudapersis.kabbandung@gmail.com',
                'stamp_path' => 'organization/stamp.png',
            ]);
        }
    }

    public function test_sekretaris_dan_ketua_dapat_menghasilkan_mengarsipkan_dan_mengunduh_pdf_surat_disetujui(): void
    {
        Storage::fake('local');

        $ketua = $this->userWithRole('ketua', ['name' => 'Hanafi Anshory', 'npa' => '09.2040']);
        $sekretaris = $this->userWithRole('sekretaris', ['name' => 'Herman Sinar Masjati', 'npa' => '13.3639']);
        $this->seedSignaturesAndStamp($ketua, $sekretaris);

        $letter = $this->createLetter($sekretaris, $ketua, 'approved');

        // Verifikasi konten HTML final memuat nomor, NPA, TTD Ketua & Sekretaris, cap, tanpa watermark DRAF
        $service = app(LetterPdfService::class);
        $viewData = $service->buildPdfViewData($letter);
        $renderedHtml = view('surat-keluar.pdf.final', $viewData)->render();

        $this->assertStringContainsString('105/I.2/JJ-C.6/IX/2026', $renderedHtml);
        $this->assertStringContainsString('Hanafi Anshory', $renderedHtml);
        $this->assertStringContainsString('09.2040', $renderedHtml);
        $this->assertStringContainsString('Herman Sinar Masjati', $renderedHtml);
        $this->assertStringContainsString('13.3639', $renderedHtml);
        $this->assertStringContainsString('alt="TTD Ketua"', $renderedHtml);
        $this->assertStringContainsString('alt="TTD Sekretaris"', $renderedHtml);
        $this->assertStringContainsString('alt="Cap Organisasi"', $renderedHtml);
        $this->assertStringNotContainsString('DRAF · Pratinjau Sementara', $renderedHtml);

        // AC-15: Sekretaris mengunduh PDF -> file diarsipkan di storage dan pdf_path tersimpan
        $res = $this->actingAs($sekretaris)
            ->get(route('surat-keluar.draf.pdf', $letter));

        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));

        $letter->refresh();
        $this->assertNotNull($letter->pdf_path);
        $this->assertTrue(Storage::disk('local')->exists($letter->pdf_path));
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($letter->pdf_path));

        // Ketua PD juga dapat mengunduh ulang PDF arsip yang sama
        $archivedPath = $letter->pdf_path;
        $this->actingAs($ketua)
            ->get(route('surat-keluar.draf.pdf', $letter))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($archivedPath, $letter->fresh()->pdf_path);

        // Halaman detail surat menampilkan tombol Unduh PDF
        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.draf.show', $letter))
            ->assertOk()
            ->assertSee('Unduh PDF');
    }

    public function test_unduh_pdf_ditolak_untuk_surat_belum_disetujui(): void
    {
        Storage::fake('local');

        $ketua = $this->userWithRole('ketua');
        $sekretaris = $this->userWithRole('sekretaris');

        // AC-16 & BR-05: status draft, pending_approval, dan revision_needed ditolak
        foreach (['draft', 'pending_approval', 'revision_needed'] as $idx => $status) {
            $letter = $this->createLetter($sekretaris, $ketua, $status, null, 200 + $idx);

            $this->actingAs($sekretaris)
                ->get(route('surat-keluar.draf.pdf', $letter))
                ->assertRedirect(route('surat-keluar.draf.show', $letter))
                ->assertSessionHas('error', 'PDF hanya dapat dihasilkan untuk surat yang sudah disetujui.');

            $this->actingAs($sekretaris)
                ->getJson(route('surat-keluar.draf.pdf', $letter))
                ->assertUnprocessable()
                ->assertJsonPath('message', 'PDF hanya dapat dihasilkan untuk surat yang sudah disetujui.');

            $this->assertNull($letter->fresh()->pdf_path);
        }
    }

    public function test_role_selain_sekretaris_dan_ketua_ditolak_403_saat_unduh_pdf(): void
    {
        Storage::fake('local');

        $ketua = $this->userWithRole('ketua');
        $sekretaris = $this->userWithRole('sekretaris');
        $bidangAdmin = $this->userWithRole('bidang_administrasi');
        $superAdmin = $this->userWithRole('superadmin');
        $anggota = $this->userWithRole('anggota');

        $letter = $this->createLetter($sekretaris, $ketua, 'approved');

        foreach ([$bidangAdmin, $superAdmin, $anggota] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('surat-keluar.draf.pdf', $letter))
                ->assertForbidden();
        }
    }

    public function test_pdf_template_docx_merender_teks_arab_terangkai_tanpa_aspect_ratio_dan_menyisipkan_ttd_cap(): void
    {
        Storage::fake('local');

        $ketua = $this->userWithRole('ketua', ['name' => 'Hanafi Anshory', 'npa' => '09.2040']);
        $sekretaris = $this->userWithRole('sekretaris', ['name' => 'Herman Sinar Masjati', 'npa' => '13.3639']);
        $this->seedSignaturesAndStamp($ketua, $sekretaris);

        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);

        $relPath = 'letter-templates/final-arabic-sig.docx';
        $fullPath = Storage::disk('local')->path($relPath);
        @mkdir(dirname($fullPath), 0777, true);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($fullPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/><Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/styles.xml', '<?xml version="1.0" encoding="UTF-8"?><w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:style w:type="paragraph" w:styleId="Heading1"><w:pPr><w:bidi/><w:jc w:val="right"/></w:pPr><w:rPr><w:sz w:val="40"/></w:rPr></w:style></w:styles>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:wpg="http://schemas.microsoft.com/office/word/2010/wordprocessingGroup" xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"><w:body><w:p><w:r><w:t>Nomor: {{nomor_surat}}</w:t></w:r></w:p><w:p><w:pPr><w:pStyle w:val="Heading1"/></w:pPr><w:r><w:rPr><w:szCs w:val="40"/><w:rtl/></w:rPr><w:t>الله يأخذ بأيدينا</w:t></w:r></w:p><w:p><w:pPr><w:jc w:val="center"/></w:pPr><w:r><w:drawing><wp:inline><wp:extent cx="5684404" cy="1477819"/><a:graphic><a:graphicData><wpg:wgp><wpg:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="5684404" cy="1477819"/><a:chOff x="0" y="0"/><a:chExt cx="4000000" cy="1200000"/></a:xfrm></wpg:grpSpPr><wps:wsp><wps:spPr><a:xfrm><a:off x="100000" y="0"/><a:ext cx="800000" cy="200000"/></a:xfrm></wps:spPr><wps:txbx><w:txbxContent><w:p><w:r><w:t>Ketua,</w:t></w:r></w:p></w:txbxContent></wps:txbx></wps:wsp><wps:wsp><wps:spPr><a:xfrm><a:off x="2800000" y="0"/><a:ext cx="800000" cy="200000"/></a:xfrm></wps:spPr><wps:txbx><w:txbxContent><w:p><w:r><w:t>Sekretaris,</w:t></w:r></w:p></w:txbxContent></wps:txbx></wps:wsp></wpg:wgp></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p><w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="522" w:right="1185" w:bottom="1701" w:left="964"/></w:sectPr></w:body></w:document>');
        $zip->close();

        $template = LetterTemplate::create([
            'letter_type_id'    => $type->id,
            'name'              => 'Template Final PDF',
            'file_path'         => $relPath,
            'original_filename' => 'final-arabic-sig.docx',
            'variables'         => [],
            'is_active'         => true,
        ]);

        $letter = $this->createLetter($sekretaris, $ketua, 'approved', $template);

        $service = app(LetterPdfService::class);
        $viewData = $service->buildPdfViewData($letter);
        $html = view('surat-keluar.pdf.final', $viewData)->render();

        $this->assertStringNotContainsString('aspect-ratio', $html);
        $this->assertStringContainsString('DejaVu Sans', $html);
        $this->assertStringContainsString(ArabicPdfShaper::shape('الله يأخذ بأيدينا'), $html);
        $this->assertStringContainsString('data-sig-asset="1"', $html);
        $this->assertStringContainsString('alt="TTD Ketua"', $html);
        $this->assertStringContainsString('alt="TTD Sekretaris"', $html);
        $this->assertStringContainsString('alt="Cap Organisasi"', $html);

        $storedPath = $service->generateAndStore($letter);
        $this->assertTrue(Storage::disk('local')->exists($storedPath));
        $this->assertStringStartsWith('%PDF-', Storage::disk('local')->get($storedPath));
    }

    public function test_sekretaris_dan_ketua_dapat_mengunduh_docx_asli_terisi_placeholder_dan_non_approved_ditolak(): void
    {
        Storage::fake('local');

        $ketua = $this->userWithRole('ketua', ['name' => 'Hanafi Anshory', 'npa' => '09.2040']);
        $sekretaris = $this->userWithRole('sekretaris', ['name' => 'Herman Sinar Masjati', 'npa' => '13.3639']);
        $anggota = $this->userWithRole('anggota');

        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);

        $relPath = 'letter-templates/native-word.docx';
        $fullPath = Storage::disk('local')->path($relPath);
        @mkdir(dirname($fullPath), 0777, true);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($fullPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        // Uji placeholder yang terpecah di beberapa <w:t> serta baris baru di {{kepada}}
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Nomor: {{</w:t></w:r><w:r><w:t>nomor_surat</w:t></w:r><w:r><w:t>}}</w:t></w:r></w:p><w:p><w:r><w:t>Perihal: {{perihal}}</w:t></w:r></w:p><w:p><w:r><w:t>{{nama_ketua}} / {{nama_sekretaris}}</w:t></w:r></w:p></w:body></w:document>');
        $zip->close();

        $template = LetterTemplate::create([
            'letter_type_id'    => $type->id,
            'name'              => 'Template Word Asli',
            'file_path'         => $relPath,
            'original_filename' => 'native-word.docx',
            'variables'         => [],
            'is_active'         => true,
        ]);

        // Surat belum disetujui ditolak 422
        $draftLetter = $this->createLetter($sekretaris, $ketua, 'draft', $template, 301);
        $this->actingAs($sekretaris)
            ->getJson(route('surat-keluar.draf.docx', $draftLetter))
            ->assertUnprocessable();

        // Surat disetujui bisa diunduh sebagai .docx oleh Sekretaris & Ketua
        $approvedLetter = $this->createLetter($sekretaris, $ketua, 'approved', $template, 302);
        $res = $this->actingAs($sekretaris)
            ->get(route('surat-keluar.draf.docx', $approvedLetter));

        $res->assertOk();
        $res->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        // Verifikasi isi word/document.xml hasil unduhan benar-benar terisi tanpa sisa {{...}}
        $storedDocx = Storage::disk('local')->path('outgoing-letters/docx/'.$approvedLetter->id.'-'.\Illuminate\Support\Str::slug($approvedLetter->letter_number).'.docx');
        $this->assertFileExists($storedDocx);

        $checkZip = new \ZipArchive();
        $this->assertTrue($checkZip->open($storedDocx) === true);
        $docXml = (string) $checkZip->getFromName('word/document.xml');
        $checkZip->close();

        $this->assertStringContainsString('302/I.2/JJ-C.6/IX/2026', $docXml);
        $this->assertStringContainsString('Undangan Tautsiqul Jamiyah', $docXml);
        $this->assertStringContainsString('Hanafi Anshory', $docXml);
        $this->assertStringContainsString('Herman Sinar Masjati', $docXml);
        $this->assertStringNotContainsString('{{nomor_surat}}', $docXml);
        $this->assertStringNotContainsString('{{perihal}}', $docXml);

        // Ketua PD juga boleh, Anggota ditolak 403
        $this->actingAs($ketua)
            ->get(route('surat-keluar.draf.docx', $approvedLetter))
            ->assertOk();

        $this->actingAs($anggota)
            ->get(route('surat-keluar.draf.docx', $approvedLetter))
            ->assertForbidden();
    }

    public function test_unduh_docx_menyisipkan_ttd_dan_cap_secara_native_di_dalam_file_word(): void
    {
        Storage::fake('local');

        $ketua = $this->userWithRole('ketua', ['name' => 'Hanafi Anshory', 'npa' => '09.2040']);
        $sekretaris = $this->userWithRole('sekretaris', ['name' => 'Herman Sinar Masjati', 'npa' => '13.3639']);
        $this->seedSignaturesAndStamp($ketua, $sekretaris);

        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);

        $relPath = 'letter-templates/native-sig.docx';
        $fullPath = Storage::disk('local')->path($relPath);
        @mkdir(dirname($fullPath), 0777, true);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($fullPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:wpg="http://schemas.microsoft.com/office/word/2010/wordprocessingGroup" xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"><w:body><w:p><w:r><w:t>Nomor: {{nomor_surat}}</w:t></w:r></w:p><w:p><w:r><w:drawing><wp:inline><wp:extent cx="5684404" cy="1477819"/><a:graphic><a:graphicData><wpg:wgp><wpg:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="5684404" cy="1477819"/><a:chOff x="0" y="0"/><a:chExt cx="4000000" cy="1200000"/></a:xfrm></wpg:grpSpPr><wps:wsp><wps:spPr><a:xfrm><a:off x="100000" y="0"/><a:ext cx="800000" cy="200000"/></a:xfrm></wps:spPr><wps:txbx><w:txbxContent><w:p><w:r><w:t>Ketua,</w:t></w:r></w:p></w:txbxContent></wps:txbx></wps:wsp><wps:wsp><wps:spPr><a:xfrm><a:off x="2800000" y="0"/><a:ext cx="800000" cy="200000"/></a:xfrm></wps:spPr><wps:txbx><w:txbxContent><w:p><w:r><w:t>Sekretaris,</w:t></w:r></w:p></w:txbxContent></wps:txbx></wps:wsp></wpg:wgp></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p></w:body></w:document>');
        $zip->close();

        $template = LetterTemplate::create([
            'letter_type_id'    => $type->id,
            'name'              => 'Template Native Sig',
            'file_path'         => $relPath,
            'original_filename' => 'native-sig.docx',
            'variables'         => [],
            'is_active'         => true,
        ]);

        $letter = $this->createLetter($sekretaris, $ketua, 'approved', $template, 401);

        $docxStoragePath = app(\Modules\SuratKeluar\Services\LetterDocxService::class)->generateAndStore($letter);
        $docxZip = new \ZipArchive();
        $this->assertTrue($docxZip->open(Storage::disk('local')->path($docxStoragePath)) === true);
        $this->assertNotFalse($docxZip->getFromName('word/media/embedded_ttd_ketua.png'));
        $this->assertNotFalse($docxZip->getFromName('word/media/embedded_ttd_sekretaris.png'));
        $this->assertNotFalse($docxZip->getFromName('word/media/embedded_cap_organisasi.png'));
        $relsXml = (string) $docxZip->getFromName('word/_rels/document.xml.rels');
        $docXml = (string) $docxZip->getFromName('word/document.xml');
        $docxZip->close();

        $this->assertStringContainsString('media/embedded_ttd_ketua.png', $relsXml);
        $this->assertStringContainsString('media/embedded_ttd_sekretaris.png', $relsXml);
        $this->assertStringContainsString('media/embedded_cap_organisasi.png', $relsXml);
        $this->assertStringContainsString('pic:pic', $docXml);

        // Verifikasi unduh PDF memakai LibreOffice dari .docx bila tersedia, dan fallback DomPDF bila gagal
        $fakeLibreOffice = new class extends \Modules\SuratKeluar\Services\LibreOfficeConverter
        {
            public bool $shouldSucceed = true;

            public function isAvailable(): bool
            {
                return true;
            }

            public function convertDocxToPdf(string $docxAbsolutePath, string $outputDir): ?string
            {
                if (! $this->shouldSucceed) {
                    return null;
                }
                $out = rtrim($outputDir, '\\/').DIRECTORY_SEPARATOR.'converted.pdf';
                file_put_contents($out, '%PDF-1.4-LIBREOFFICE-OK');

                return $out;
            }
        };

        $this->app->instance(\Modules\SuratKeluar\Services\LibreOfficeConverter::class, $fakeLibreOffice);

        $pdfPath = app(LetterPdfService::class)->generateAndStore($letter, true);
        $this->assertSame('%PDF-1.4-LIBREOFFICE-OK', Storage::disk('local')->get($pdfPath));

        $fakeLibreOffice->shouldSucceed = false;
        $fallbackPdfPath = app(LetterPdfService::class)->generateAndStore($letter, true);
        $fallbackBinary = Storage::disk('local')->get($fallbackPdfPath);
        $this->assertStringStartsWith('%PDF-', $fallbackBinary);
        $this->assertNotSame('%PDF-1.4-LIBREOFFICE-OK', $fallbackBinary);
    }

    public function test_surat_disetujui_sekretaris_tetap_memakai_nama_npa_dan_ttd_ketua_pd_aktif(): void
    {
        Storage::fake('local');

        $oldPeriod = OrganizationalPeriod::create([
            'name'       => '2022-2025',
            'start_date' => '2022-01-01',
            'end_date'   => '2025-12-31',
            'is_active'  => false,
        ]);

        $ketuaRole = Role::where('slug', 'ketua')->firstOrFail();

        // 1. Mantan Ketua periode lama yang akunnya belum dinonaktifkan tetapi period_id bukan periode aktif
        $ketuaPeriodeLama = User::factory()->create([
            'name'      => 'Mantan Ketua Periode Lama',
            'npa'       => '01.1111',
            'is_active' => true,
        ]);
        $ketuaPeriodeLama->roles()->attach($ketuaRole->id, [
            'period_id'   => $oldPeriod->id,
            'assigned_by' => $ketuaPeriodeLama->id,
            'assigned_at' => now()->subYear(),
        ]);

        // 2. Ketua PD aktif saat ini (periode aktif)
        $ketuaAktif = $this->userWithRole('ketua', [
            'name'      => 'Hanafi Anshory Aktif',
            'npa'       => '09.2040',
            'is_active' => true,
        ]);

        // 3. Mantan Ketua dengan ID lebih baru namun akunnya sudah dinonaktifkan (is_active = false)
        $ketuaNonaktif = $this->userWithRole('ketua', [
            'name'      => 'Mantan Ketua Nonaktif',
            'npa'       => '02.2222',
            'is_active' => false,
        ]);

        // 4. Sekretaris yang membuat sekaligus menyetujui surat (approved_by = $sekretaris->id)
        $sekretaris = $this->userWithRole('sekretaris', [
            'name'      => 'Herman Sinar Masjati',
            'npa'       => '13.3639',
            'is_active' => true,
        ]);

        // Buat 4 berkas PNG valid yang masing-masing berbeda byte dan dimensinya
        $filePeriodeLama = \Illuminate\Http\UploadedFile::fake()->image('ttd-lama.png', 150, 55);
        $fileKetuaAktif = \Illuminate\Http\UploadedFile::fake()->image('ttd-ketua-aktif.png', 210, 80);
        $fileKetuaNonaktif = \Illuminate\Http\UploadedFile::fake()->image('ttd-nonaktif.png', 170, 65);
        $fileSekretaris = \Illuminate\Http\UploadedFile::fake()->image('ttd-sekretaris.png', 230, 85);

        $pngPeriodeLama = $filePeriodeLama->get();
        $pngKetuaAktif = $fileKetuaAktif->get();
        $pngKetuaNonaktif = $fileKetuaNonaktif->get();
        $pngSekretaris = $fileSekretaris->get();
        $pngStamp = base64_decode(self::TINY_PNG_BASE64);

        Storage::disk('local')->put('signatures/ketua-periode-lama.png', $pngPeriodeLama);
        Storage::disk('local')->put('signatures/ketua-aktif.png', $pngKetuaAktif);
        Storage::disk('local')->put('signatures/ketua-nonaktif.png', $pngKetuaNonaktif);
        Storage::disk('local')->put('signatures/sekretaris-penyetuju.png', $pngSekretaris);
        Storage::disk('local')->put('organization/stamp.png', $pngStamp);

        foreach ([
            [$ketuaPeriodeLama, 'signatures/ketua-periode-lama.png'],
            [$ketuaAktif, 'signatures/ketua-aktif.png'],
            [$ketuaNonaktif, 'signatures/ketua-nonaktif.png'],
            [$sekretaris, 'signatures/sekretaris-penyetuju.png'],
        ] as [$owner, $sigPath]) {
            SignatureImage::create([
                'user_id'     => $owner->id,
                'file_path'   => $sigPath,
                'is_active'   => true,
                'uploaded_at' => now(),
            ]);
        }

        OrganizationProfile::create([
            'org_name'   => 'PD Pemuda Persis Kabupaten Bandung',
            'address'    => 'Jl. Raya Banjaran, Blk Pesantren Persis 3 Pameungpeuk',
            'email'      => 'pdpemudapersis.kabbandung@gmail.com',
            'stamp_path' => 'organization/stamp.png',
        ]);

        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);
        $relPath = 'letter-templates/sekretaris-approved-sig.docx';
        $fullPath = Storage::disk('local')->path($relPath);
        @mkdir(dirname($fullPath), 0777, true);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($fullPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:wpg="http://schemas.microsoft.com/office/word/2010/wordprocessingGroup" xmlns:wps="http://schemas.microsoft.com/office/word/2010/wordprocessingShape"><w:body><w:p><w:r><w:t>Nomor: {{nomor_surat}}</w:t></w:r></w:p><w:p><w:r><w:t>Ketua: {{nama_ketua}} ({{npa_ketua}}) | Sekretaris: {{nama_sekretaris}} ({{npa_sekretaris}})</w:t></w:r></w:p><w:p><w:r><w:drawing><wp:inline><wp:extent cx="5684404" cy="1477819"/><a:graphic><a:graphicData><wpg:wgp><wpg:grpSpPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="5684404" cy="1477819"/><a:chOff x="0" y="0"/><a:chExt cx="4000000" cy="1200000"/></a:xfrm></wpg:grpSpPr><wps:wsp><wps:spPr><a:xfrm><a:off x="100000" y="0"/><a:ext cx="800000" cy="200000"/></a:xfrm></wps:spPr><wps:txbx><w:txbxContent><w:p><w:r><w:t>Ketua,</w:t></w:r></w:p></w:txbxContent></wps:txbx></wps:wsp><wps:wsp><wps:spPr><a:xfrm><a:off x="2800000" y="0"/><a:ext cx="800000" cy="200000"/></a:xfrm></wps:spPr><wps:txbx><w:txbxContent><w:p><w:r><w:t>Sekretaris,</w:t></w:r></w:p></w:txbxContent></wps:txbx></wps:wsp></wpg:wgp></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p></w:body></w:document>');
        $zip->close();

        $template = LetterTemplate::create([
            'letter_type_id'    => $type->id,
            'name'              => 'Template Sekretaris Approve',
            'file_path'         => $relPath,
            'original_filename' => 'sekretaris-approved-sig.docx',
            'variables'         => [],
            'is_active'         => true,
        ]);

        // Surat disetujui oleh Sekretaris ($letter->approved_by === $sekretaris->id)
        $letter = $this->createLetter($sekretaris, $sekretaris, 'approved', $template, 501);
        $this->assertSame($sekretaris->id, $letter->approved_by);

        $expectedKetuaDataUri = 'data:image/png;base64,'.base64_encode($pngKetuaAktif);
        $expectedSekretarisDataUri = 'data:image/png;base64,'.base64_encode($pngSekretaris);

        // 1. Verifikasi LetterPdfService mengambil nama, NPA, dan PNG TTD milik Ketua PD aktif
        $pdfService = app(LetterPdfService::class);
        $viewData = $pdfService->buildPdfViewData($letter);

        $this->assertSame('Hanafi Anshory Aktif', $viewData['variables']['nama_ketua']);
        $this->assertSame('09.2040', $viewData['variables']['npa_ketua']);
        $this->assertSame('Herman Sinar Masjati', $viewData['variables']['nama_sekretaris']);
        $this->assertSame('13.3639', $viewData['variables']['npa_sekretaris']);
        $this->assertSame($expectedKetuaDataUri, $viewData['mediaAssets']['ttd_ketua']);
        $this->assertSame($expectedSekretarisDataUri, $viewData['mediaAssets']['ttd_sekretaris']);
        $this->assertNotSame($viewData['mediaAssets']['ttd_sekretaris'], $viewData['mediaAssets']['ttd_ketua']);

        // 2. Verifikasi LetterDocxService menyematkan nama, NPA, dan file PNG milik Ketua PD aktif
        $docxService = app(\Modules\SuratKeluar\Services\LetterDocxService::class);
        $mediaPaths = $docxService->resolveMediaFilePaths($letter);
        $this->assertSame(Storage::disk('local')->path('signatures/ketua-aktif.png'), $mediaPaths['ttd_ketua']);
        $this->assertSame(Storage::disk('local')->path('signatures/sekretaris-penyetuju.png'), $mediaPaths['ttd_sekretaris']);

        $docxStoragePath = $docxService->generateAndStore($letter);
        $docxZip = new \ZipArchive();
        $this->assertTrue($docxZip->open(Storage::disk('local')->path($docxStoragePath)) === true);
        $embeddedKetuaPng = $docxZip->getFromName('word/media/embedded_ttd_ketua.png');
        $embeddedSekretarisPng = $docxZip->getFromName('word/media/embedded_ttd_sekretaris.png');
        $docXml = (string) $docxZip->getFromName('word/document.xml');
        $docxZip->close();

        $this->assertStringContainsString('Hanafi Anshory Aktif (09.2040)', $docXml);
        $this->assertStringContainsString('Herman Sinar Masjati (13.3639)', $docXml);
        $this->assertStringNotContainsString('Mantan Ketua Nonaktif', $docXml);
        $this->assertStringNotContainsString('Mantan Ketua Periode Lama', $docXml);

        $this->assertSame($pngKetuaAktif, $embeddedKetuaPng);
        $this->assertSame($pngSekretaris, $embeddedSekretarisPng);
        $this->assertNotSame($pngSekretaris, $embeddedKetuaPng);
        $this->assertNotSame($pngKetuaNonaktif, $embeddedKetuaPng);
        $this->assertNotSame($pngPeriodeLama, $embeddedKetuaPng);
    }
}
