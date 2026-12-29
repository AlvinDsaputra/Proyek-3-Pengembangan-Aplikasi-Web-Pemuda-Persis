<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\LetterVariableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Tests\Feature\SuratKeluar\Concerns\MakesDocxTemplates;
use Tests\TestCase;

class GeneralTemplateTest extends TestCase
{
    use MakesDocxTemplates;
    use RefreshDatabase;

    private const GENERAL_PLACEHOLDERS = ['nomor_surat', 'perihal', 'kepada', 'kota', 'isi_surat', 'nama_ketua'];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(LetterVariableSeeder::class);
    }

    private function userWithRole(string $slug, ?array $permissions = null): User
    {
        $effectivePermissions = $permissions ?? match ($slug) {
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
            'ketua' => ['surat.view', 'surat.approval.approve'],
            default => [],
        };

        $roleSlug = $permissions === null ? $slug : $slug.'_'.uniqid();
        $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id')
            ?? DB::table('roles')->insertGetId([
                'name' => $slug, 'slug' => $roleSlug, 'created_at' => now(), 'updated_at' => now(),
            ]);

        foreach ($effectivePermissions as $permission) {
            $permissionId = DB::table('permissions')->where('slug', $permission)->value('id')
                ?? DB::table('permissions')->insertGetId([
                    'name' => $permission, 'slug' => $permission, 'module' => 'surat',
                ]);
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        $user = User::factory()->create();
        $user->roles()->attach($roleId, ['assigned_by' => $user->id, 'assigned_at' => now()]);

        return $user;
    }

    private function template(?LetterType $type, string $name, array $variables, bool $active = true): LetterTemplate
    {
        return LetterTemplate::create([
            'letter_type_id'    => $type?->id,
            'name'              => $name,
            'file_path'         => 'letter-templates/'.$name.'.docx',
            'original_filename' => $name.'.docx',
            'variables'         => $variables,
            'is_active'         => $active,
        ]);
    }

    public function test_bidang_administrasi_dapat_mengunggah_template_umum(): void
    {
        $admin = $this->userWithRole('bidang-administrasi');

        $this->actingAs($admin)
            ->post(route('surat-keluar.master.templates.store'), [
                'letter_type_id' => 'umum',
                'name'           => 'Template Umum PD',
                'template_file'  => $this->docxWithPlaceholders(self::GENERAL_PLACEHOLDERS),
                'is_active'      => '1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('surat-keluar.master.templates.index'));

        $template = LetterTemplate::where('name', 'Template Umum PD')->firstOrFail();
        $this->assertNull($template->letter_type_id);
        $this->assertContains('isi_surat', $template->variables);
    }

    public function test_jenis_surat_wajib_dipilih_kecuali_template_umum(): void
    {
        $admin = $this->userWithRole('bidang-administrasi');

        $this->actingAs($admin)
            ->post(route('surat-keluar.master.templates.store'), [
                'letter_type_id' => '',
                'name'           => 'Tanpa Jenis',
                'template_file'  => $this->docxWithPlaceholders(['isi_surat']),
            ])
            ->assertSessionHasErrors('letter_type_id');

        $this->assertDatabaseMissing('letter_templates', ['name' => 'Tanpa Jenis']);
    }

    public function test_template_khusus_diutamakan_dan_template_umum_menjadi_cadangan(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $undangan   = LetterType::create(['code' => 'C.6', 'name' => 'Surat Undangan', 'is_active' => true]);
        $tugas      = LetterType::create(['code' => 'C.7', 'name' => 'Surat Tugas', 'is_active' => true]);

        $this->template($undangan, 'Undangan Resmi', ['kota', 'nama_kegiatan', 'tempat_kegiatan']);
        $this->template(null, 'Template Umum', self::GENERAL_PLACEHOLDERS);
        $this->template(null, 'Template Umum Lama', ['isi_surat'], active: false);

        // Undangan punya template khusus: template umum tidak ditawarkan
        $this->actingAs($sekretaris)
            ->getJson(route('surat-keluar.api.templates.by-type', $undangan))
            ->assertOk()
            ->assertJsonCount(1, 'templates')
            ->assertJsonPath('templates.0.name', 'Undangan Resmi')
            ->assertJsonPath('templates.0.is_general', false)
            ->assertJsonPath('templates.0.fields.1.key', 'nama_kegiatan');

        // Surat Tugas belum punya template: pakai template umum yang aktif saja
        $this->actingAs($sekretaris)
            ->getJson(route('surat-keluar.api.templates.by-type', $tugas))
            ->assertOk()
            ->assertJsonCount(1, 'templates')
            ->assertJsonPath('templates.0.name', 'Template Umum')
            ->assertJsonPath('templates.0.is_general', true)
            ->assertJsonPath('templates.0.fields.0.key', 'kota')
            ->assertJsonPath('templates.0.fields.1.key', 'isi_surat')
            ->assertJsonPath('templates.0.fields.1.input_type', 'textarea');
    }

    public function test_template_yang_dipakai_draf_tetap_muncul_di_halaman_edit(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $tugas      = LetterType::create(['code' => 'C.7', 'name' => 'Surat Tugas', 'is_active' => true]);
        $umum       = $this->template(null, 'Template Umum', self::GENERAL_PLACEHOLDERS);

        // Setelah draf dibuat, Surat Tugas mendapat template khusus
        $this->template($tugas, 'Surat Tugas Resmi', ['kota']);

        $this->actingAs($sekretaris)
            ->getJson(route('surat-keluar.api.templates.by-type', $tugas).'?current='.$umum->id)
            ->assertOk()
            ->assertJsonCount(2, 'templates')
            ->assertJsonPath('templates.1.id', $umum->id);
    }

    public function test_draf_dengan_template_umum_menyimpan_isi_surat(): void
    {
        $sekretaris = $this->userWithRole('sekretaris', ['surat.draft.create']);
        $tugas      = LetterType::create(['code' => 'C.7', 'name' => 'Surat Tugas', 'is_active' => true]);
        $tujuan     = LetterDestinationCode::create(['code' => 'JJ', 'name' => "Jajaran Jam'iyyah", 'is_active' => true]);
        $umum       = $this->template(null, 'Template Umum', self::GENERAL_PLACEHOLDERS);
        DB::table('organizational_periods')->insert([
            'name' => '2025-2027', 'start_date' => '2025-01-01', 'end_date' => '2027-12-31', 'is_active' => true,
        ]);

        $payload = [
            'letter_type_id'             => $tugas->id,
            'letter_destination_code_id' => $tujuan->id,
            'letter_template_id'         => $umum->id,
            'letter_date'                => '2026-12-12',
            'subject'                    => 'Penugasan Panitia',
            'recipient_name'             => 'Sdr. Ahmad',
        ];

        // Isi surat wajib karena template memanggil {{isi_surat}}
        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.draf.store'), $payload + ['variables_data' => ['kota' => 'Bandung']])
            ->assertSessionHasErrors('variables_data.isi_surat');

        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.draf.store'), $payload + ['variables_data' => [
                'kota'       => 'Bandung',
                'isi_surat'  => "Paragraf pertama.\nParagraf kedua.",
                'nama_ketua' => 'Disusupkan',
            ]])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $letter = OutgoingLetter::firstOrFail();
        $this->assertSame("Paragraf pertama.\nParagraf kedua.", $letter->variables_data['isi_surat']);
        $this->assertNull($letter->body);
        $this->assertNotSame('Disusupkan', $letter->variables_data['nama_ketua']);
    }

    public function test_draf_menolak_template_khusus_milik_jenis_surat_lain(): void
    {
        $sekretaris = $this->userWithRole('sekretaris', ['surat.draft.create']);
        $undangan   = LetterType::create(['code' => 'C.6', 'name' => 'Surat Undangan', 'is_active' => true]);
        $tugas      = LetterType::create(['code' => 'C.7', 'name' => 'Surat Tugas', 'is_active' => true]);
        $tujuan     = LetterDestinationCode::create(['code' => 'JJ', 'name' => "Jajaran Jam'iyyah", 'is_active' => true]);
        $khusus     = $this->template($undangan, 'Undangan Resmi', ['kota']);

        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.draf.store'), [
                'letter_type_id'             => $tugas->id,
                'letter_destination_code_id' => $tujuan->id,
                'letter_template_id'         => $khusus->id,
                'letter_date'                => '2026-12-12',
                'subject'                    => 'Salah Template',
                'recipient_name'             => 'Sdr. Ahmad',
                'variables_data'             => ['kota' => 'Bandung'],
            ])
            ->assertSessionHasErrors('letter_template_id');
    }
}
