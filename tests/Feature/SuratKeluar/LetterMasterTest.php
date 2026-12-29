<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\LetterTypeSeeder;
use Database\Seeders\LetterVariableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\LetterVariable;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Tests\TestCase;

class LetterMasterTest extends TestCase
{
    use RefreshDatabase;

    private function defaultPermissionsForRole(string $slug): array
    {
        return match ($slug) {
            'bidang_administrasi', 'bidang-administrasi' => [
                'surat.jenis.manage',
                'surat.kode.manage',
                'surat.template.manage',
                'surat.view',
            ],
            'sekretaris' => [
                'surat.jenis.manage',
                'surat.kode.manage',
                'surat.template.manage',
                'surat.view',
                'surat.draft.create',
                'surat.draft.edit',
                'surat.draft.delete',
                'surat.draft.submit',
                'surat.approval.approve',
            ],
            'ketua' => [
                'surat.view',
                'surat.approval.approve',
            ],
            'superadmin' => [
                'surat.view',
            ],
            default => [],
        };
    }

    private function attachPermissionsToRole(int $roleId, array $permissionSlugs): void
    {
        foreach ($permissionSlugs as $permissionSlug) {
            $permissionId = DB::table('permissions')->where('slug', $permissionSlug)->value('id')
                ?? DB::table('permissions')->insertGetId([
                    'name' => $permissionSlug,
                    'slug' => $permissionSlug,
                    'module' => 'SuratKeluar',
                ]);

            DB::table('role_permissions')->insertOrIgnore([
                'role_id' => $roleId,
                'permission_id' => $permissionId,
            ]);
        }
    }

    private function createRole(string $slug, string $name, ?array $customPermissions = null): int
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => $name,
            'slug' => $slug,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->attachPermissionsToRole(
            $roleId,
            $customPermissions ?? $this->defaultPermissionsForRole($slug)
        );

        return $roleId;
    }

    private function createUserWithRoles(array $roles, ?array $customPermissions = null, array $userAttributes = []): User
    {
        $user = User::factory()->create($userAttributes);

        foreach ($roles as $slug => $name) {
            $existingId = DB::table('roles')->where('slug', $slug)->value('id');
            $roleId = $existingId ?? $this->createRole($slug, $name, $customPermissions);

            if ($existingId !== null && $customPermissions !== null) {
                $this->attachPermissionsToRole($roleId, $customPermissions);
            }

            $user->roles()->attach($roleId, [
                'assigned_by' => $user->id,
                'assigned_at' => now(),
            ]);
        }

        return $user;
    }

    private function makeDocxUpload(string $filename, string $bodyText, ?string $headerText = null): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'docx_');
        $zip = new \ZipArchive();
        $zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        $headerOverride = $headerText !== null
            ? '<Override PartName="/word/header1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml"/>'
            : '';

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .$headerOverride
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>');

        $escapedBody = htmlspecialchars($bodyText, ENT_XML1);
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body><w:p><w:r><w:t>'.$escapedBody.'</w:t></w:r></w:p></w:body>'
            .'</w:document>');

        if ($headerText !== null) {
            $escapedHeader = htmlspecialchars($headerText, ENT_XML1);
            $zip->addFromString('word/header1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<w:hdr xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
                .'<w:p><w:r><w:t>'.$escapedHeader.'</w:t></w:r></w:p>'
                .'</w:hdr>');
        }

        $zip->close();

        return new UploadedFile(
            $tmpPath,
            $filename,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true
        );
    }

    public function test_bidang_administrasi_sekretaris_dan_akun_multi_role_dapat_mengakses_master_surat(): void
    {
        $adminBidang = $this->createUserWithRoles(['bidang_administrasi' => 'Bidang Administrasi']);
        $sekretaris = $this->createUserWithRoles(['sekretaris' => 'Sekretaris']);
        $multiRole = $this->createUserWithRoles([
            'sekretaris' => 'Sekretaris',
            'bidang_administrasi' => 'Bidang Administrasi',
        ]);

        foreach ([$adminBidang, $sekretaris, $multiRole] as $user) {
            $this->actingAs($user)
                ->get(route('surat-keluar.master.letter-types.index'))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('surat-keluar.master.destination-codes.index'))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('surat-keluar.master.templates.index'))
                ->assertOk();

            $this->actingAs($user)
                ->get(route('surat-keluar.master.variables.index'))
                ->assertOk();
        }

        // Sekretaris dapat menambah Jenis Surat & Kode Tujuan secara langsung
        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.master.letter-types.store'), [
                'code' => 'C.77',
                'name' => 'Surat Keterangan Sekretariat',
                'is_active' => '1',
            ])
            ->assertRedirect(route('surat-keluar.master.letter-types.index'));

        $this->assertDatabaseHas('letter_types', ['code' => 'C.77']);
    }

    public function test_role_tanpa_permission_master_surat_ditolak_403(): void
    {
        $superAdmin = $this->createUserWithRoles(['superadmin' => 'Super Admin']);
        $ketua = $this->createUserWithRoles(['ketua' => 'Ketua']);
        $anggota = $this->createUserWithRoles(['anggota' => 'Anggota']);

        foreach ([$superAdmin, $ketua, $anggota] as $user) {
            $this->actingAs($user)
                ->get(route('surat-keluar.master.letter-types.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('surat-keluar.master.destination-codes.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('surat-keluar.master.templates.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('surat-keluar.master.variables.index'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('surat-keluar.master.letter-types.store'), [
                    'code' => 'C.99',
                    'name' => 'Surat Ilegal',
                ])
                ->assertForbidden();
        }
    }

    public function test_permission_granular_master_surat_dan_blokir_akun_nonaktif(): void
    {
        $hanyaJenis = $this->createUserWithRoles(
            ['custom_jenis' => 'Kelola Jenis Saja'],
            ['surat.jenis.manage']
        );

        // Hanya punya surat.jenis.manage -> Jenis Surat & Kalender Hijriah 200/302, tetapi Kode Tujuan & Template/Variabel 403
        $this->actingAs($hanyaJenis)
            ->get(route('surat-keluar.master.letter-types.index'))
            ->assertOk();

        $this->actingAs($hanyaJenis)
            ->post(route('surat-keluar.master.letter-types.store'), [
                'code' => 'C.88',
                'name' => 'Surat Khusus Granular',
                'is_active' => '1',
            ])
            ->assertRedirect(route('surat-keluar.master.letter-types.index'));

        $this->actingAs($hanyaJenis)
            ->get(route('surat-keluar.master.hijri-months.index'))
            ->assertOk();

        $this->actingAs($hanyaJenis)
            ->get(route('surat-keluar.master.destination-codes.index'))
            ->assertForbidden();

        $this->actingAs($hanyaJenis)
            ->post(route('surat-keluar.master.destination-codes.store'), [
                'code' => 'X.01',
                'name' => 'Tujuan Tidak Diizinkan',
            ])
            ->assertForbidden();

        $this->actingAs($hanyaJenis)
            ->get(route('surat-keluar.master.templates.index'))
            ->assertForbidden();

        $this->actingAs($hanyaJenis)
            ->get(route('surat-keluar.master.variables.index'))
            ->assertForbidden();

        // Akun nonaktif (is_active = false) ditolak 403 meskipun memiliki seluruh permission master surat
        $sekretarisNonaktif = $this->createUserWithRoles(
            ['sekretaris' => 'Sekretaris'],
            null,
            ['is_active' => false]
        );

        $this->actingAs($sekretarisNonaktif)
            ->get(route('surat-keluar.master.letter-types.index'))
            ->assertForbidden();

        $this->actingAs($sekretarisNonaktif)
            ->get(route('surat-keluar.master.templates.index'))
            ->assertForbidden();
    }

    public function test_seeder_jenis_surat_dan_variabel_berjalan_tanpa_error(): void
    {
        $this->seed(LetterTypeSeeder::class);
        $this->seed(LetterVariableSeeder::class);

        $this->assertDatabaseHas('letter_types', ['code' => 'C.6']);
        $this->assertDatabaseHas('letter_variables', ['key' => 'nomor_surat', 'source' => 'system']);
        $this->assertDatabaseHas('letter_variables', ['key' => 'ttd_ketua', 'source' => 'system']);
        $this->assertDatabaseHas('letter_variables', ['key' => 'cap_organisasi', 'source' => 'system']);
    }

    public function test_crud_jenis_surat_dan_kode_tujuan_berjalan_normal(): void
    {
        $admin = $this->createUserWithRoles(['bidang_administrasi' => 'Bidang Administrasi']);

        // Create Jenis Surat aktif
        $this->actingAs($admin)
            ->post(route('surat-keluar.master.letter-types.store'), [
                'code' => 'c.11',
                'name' => 'Surat Rekomendasi',
                'description' => 'Rekomendasi kader atau kegiatan',
                'is_active' => '1',
            ])
            ->assertRedirect(route('surat-keluar.master.letter-types.index'));

        $this->assertDatabaseHas('letter_types', [
            'code' => 'C.11',
            'name' => 'Surat Rekomendasi',
            'is_active' => true,
        ]);

        // Create Jenis Surat dengan checkbox is_active tidak dicentang
        $this->actingAs($admin)
            ->post(route('surat-keluar.master.letter-types.store'), [
                'code' => 'C.12',
                'name' => 'Surat Nonaktif Awal',
            ])
            ->assertRedirect(route('surat-keluar.master.letter-types.index'));

        $this->assertDatabaseHas('letter_types', [
            'code' => 'C.12',
            'is_active' => false,
        ]);

        $letterType = LetterType::where('code', 'C.11')->firstOrFail();

        // Update Jenis Surat
        $this->actingAs($admin)
            ->put(route('surat-keluar.master.letter-types.update', $letterType), [
                'code' => 'C.11',
                'name' => 'Surat Rekomendasi Resmi',
                'description' => 'Updated',
            ])
            ->assertRedirect(route('surat-keluar.master.letter-types.index'));

        $this->assertDatabaseHas('letter_types', [
            'id' => $letterType->id,
            'name' => 'Surat Rekomendasi Resmi',
            'is_active' => false,
        ]);

        // Create Kode Tujuan
        $this->actingAs($admin)
            ->post(route('surat-keluar.master.destination-codes.store'), [
                'code' => 'J.999',
                'name' => 'PC Pemuda Persis Testing',
                'is_active' => '1',
            ])
            ->assertRedirect(route('surat-keluar.master.destination-codes.index'));

        $this->assertDatabaseHas('letter_destination_codes', [
            'code' => 'J.999',
            'is_active' => true,
        ]);
    }

    public function test_upload_template_docx_validasi_placeholder_dan_endpoint_fetch_api(): void
    {
        Storage::fake('local');
        $this->seed(LetterVariableSeeder::class);

        $admin = $this->createUserWithRoles(['bidang_administrasi' => 'Bidang Administrasi']);
        $sekretaris = $this->createUserWithRoles(['sekretaris' => 'Sekretaris']);
        $anggota = $this->createUserWithRoles(['anggota' => 'Anggota']);

        $typeUndangan = LetterType::create([
            'code' => 'C.6',
            'name' => 'Surat Undangan',
            'is_active' => true,
        ]);
        $typeEdaran = LetterType::create([
            'code' => 'C.3',
            'name' => 'Surat Edaran',
            'is_active' => true,
        ]);

        // Tolak jika placeholder belum terdaftar di Master Variabel
        $invalidDocx = $this->makeDocxUpload('invalid.docx', 'Halo {{variabel_tidak_terdaftar}}');
        $this->actingAs($admin)
            ->post(route('surat-keluar.master.templates.store'), [
                'letter_type_id' => $typeUndangan->id,
                'name' => 'Template Salah Tag',
                'template_file' => $invalidDocx,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('template_file');

        // Simpan template valid (.docx dengan tag di header dan body, termasuk spasi di dalam {{ ... }})
        $validDocx = $this->makeDocxUpload(
            'undangan.docx',
            'Undangan kegiatan {{ nama_kegiatan }} pada {{hari_tanggal_kegiatan}}',
            'Nomor: {{nomor_surat}}'
        );

        $this->actingAs($admin)
            ->post(route('surat-keluar.master.templates.store'), [
                'letter_type_id' => $typeUndangan->id,
                'name' => 'Template Undangan Musyawarah',
                'default_subject' => 'Undangan Musyawarah Kerja',
                'template_file' => $validDocx,
                'is_active' => '1',
            ])
            ->assertRedirect(route('surat-keluar.master.templates.index'));

        $template = LetterTemplate::where('name', 'Template Undangan Musyawarah')->firstOrFail();
        $this->assertEqualsCanonicalizing(
            ['nomor_surat', 'nama_kegiatan', 'hari_tanggal_kegiatan'],
            $template->variables
        );
        Storage::disk('local')->assertExists($template->file_path);

        // Template nonaktif tidak muncul di Fetch API
        LetterTemplate::create([
            'letter_type_id' => $typeUndangan->id,
            'name' => 'Template Arsip Lama',
            'default_subject' => 'Lama',
            'file_path' => 'letter-templates/lama.docx',
            'original_filename' => 'lama.docx',
            'variables' => ['nama_kegiatan'],
            'is_active' => false,
        ]);

        // Filter jenis surat + search tidak membocorkan jenis surat lain
        LetterTemplate::create([
            'letter_type_id' => $typeEdaran->id,
            'name' => 'Template Edaran Khusus',
            'default_subject' => 'Undangan Musyawarah Kerja',
            'file_path' => 'letter-templates/edaran.docx',
            'original_filename' => 'edaran.docx',
            'variables' => ['isi_surat'],
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('surat-keluar.master.templates.index', [
                'letter_type_id' => $typeUndangan->id,
                'search' => 'Musyawarah',
            ]))
            ->assertOk()
            ->assertSee('Template Undangan Musyawarah')
            ->assertDontSee('Template Edaran Khusus');

        // Download template berhasil untuk Bidang Administrasi
        $this->actingAs($admin)
            ->get(route('surat-keluar.master.templates.download', $template))
            ->assertOk();

        // Anggota ditolak mengakses Fetch API template
        $this->actingAs($anggota)
            ->getJson(route('surat-keluar.api.templates.by-type', $typeUndangan))
            ->assertForbidden();

        // Sekretaris memanggil Fetch API JSON: hanya template aktif & hanya variabel input
        $this->actingAs($sekretaris)
            ->getJson(route('surat-keluar.api.templates.by-type', $typeUndangan))
            ->assertOk()
            ->assertJsonPath('letter_type.code', 'C.6')
            ->assertJsonCount(1, 'templates')
            ->assertJsonPath('templates.0.name', 'Template Undangan Musyawarah')
            ->assertJsonCount(2, 'templates.0.fields')
            ->assertJsonPath('templates.0.fields.0.key', 'nama_kegiatan');

        // Proteksi hapus template yang sudah dipakai surat keluar
        $period = OrganizationalPeriod::create([
            'name' => '2026-2029',
            'start_date' => '2026-01-01',
            'end_date' => '2029-12-31',
            'is_active' => true,
        ]);

        OutgoingLetter::create([
            'organizational_period_id' => $period->id,
            'letter_type_id' => $typeUndangan->id,
            'letter_template_id' => $template->id,
            'created_by' => $sekretaris->id,
            'letter_date' => '2026-12-11',
            'subject' => 'Undangan Musyawarah Kerja',
            'recipient_name' => 'Ketua PC',
            'status' => 'draft',
        ]);

        $this->actingAs($admin)
            ->delete(route('surat-keluar.master.templates.destroy', $template))
            ->assertRedirect(route('surat-keluar.master.templates.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('letter_templates', ['id' => $template->id]);
        Storage::disk('local')->assertExists($template->file_path);
    }

    public function test_crud_master_variabel_dan_proteksi_hapus(): void
    {
        $this->seed(LetterVariableSeeder::class);
        $admin = $this->createUserWithRoles(['bidang_administrasi' => 'Bidang Administrasi']);

        // Tambah variabel baru
        $this->actingAs($admin)
            ->post(route('surat-keluar.master.variables.store'), [
                'key' => 'nama_narasumber',
                'label' => 'Nama Narasumber',
                'group' => 'isi',
                'input_type' => 'text',
                'placeholder' => 'Contoh: Ust. Fulan',
                'max_length' => 120,
                'is_required' => '1',
            ])
            ->assertRedirect(route('surat-keluar.master.variables.index'));

        $variable = LetterVariable::where('key', 'nama_narasumber')->firstOrFail();

        // Update label variabel
        $this->actingAs($admin)
            ->put(route('surat-keluar.master.variables.update', $variable), [
                'label' => 'Nama Pemateri',
                'group' => 'isi',
                'input_type' => 'text',
                'max_length' => 150,
            ])
            ->assertRedirect(route('surat-keluar.master.variables.index'));

        $this->assertDatabaseHas('letter_variables', [
            'id' => $variable->id,
            'label' => 'Nama Pemateri',
            'is_required' => false,
        ]);

        // Variabel sistem tidak dapat dihapus
        $systemVar = LetterVariable::where('key', 'nomor_surat')->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('surat-keluar.master.variables.destroy', $systemVar))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('letter_variables', ['id' => $systemVar->id]);

        // Variabel input yang dipakai template tidak dapat dihapus
        $type = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);
        LetterTemplate::create([
            'letter_type_id' => $type->id,
            'name' => 'Template Pakai Variabel',
            'file_path' => 'letter-templates/test.docx',
            'original_filename' => 'test.docx',
            'variables' => ['nama_narasumber'],
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('surat-keluar.master.variables.destroy', $variable))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('letter_variables', ['id' => $variable->id]);

        // Variabel input yang tidak dipakai bisa dihapus
        $unused = LetterVariable::create([
            'key' => 'catatan_khusus',
            'label' => 'Catatan Khusus',
            'group' => 'penutup',
            'source' => LetterVariable::SOURCE_INPUT,
            'input_type' => 'text',
            'is_required' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('surat-keluar.master.variables.destroy', $unused))
            ->assertRedirect(route('surat-keluar.master.variables.index'))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('letter_variables', ['id' => $unused->id]);
    }
}
