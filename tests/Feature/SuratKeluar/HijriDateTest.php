<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\HijriMonthSeeder;
use Database\Seeders\LetterVariableSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\SuratKeluar\Models\HijriMonth;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterTemplate;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\LetterVariable;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Modules\SuratKeluar\Services\LetterDate;
use Tests\TestCase;

/** Acuan: contoh surat undangan mitra (Undangan Tautsiqul Jamiyah, September 2026). */
class HijriDateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(HijriMonthSeeder::class);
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

    public function test_tanggal_hijriah_sama_dengan_contoh_surat_mitra(): void
    {
        // Titimangsa: "Pameungpeuk, 13 Rabiul Akhir 1448 H / 24 September 2026"
        $this->assertSame('13 Rabiul Akhir 1448 H', LetterDate::hijriText('2026-09-24'));
        $this->assertSame('24 September 2026', LetterDate::masehiText('2026-09-24'));

        // Hari kegiatan: "Ahad, 27 September 2026 M/16 Rabiul Akhir 1448 H"
        $this->assertSame('Ahad, 27 September 2026 M/16 Rabiul Akhir 1448 H', LetterDate::dayDateText('2026-09-27'));
        $this->assertFalse(LetterDate::hijri('2026-09-27')['estimated']);
    }

    public function test_nama_hari_memakai_istilah_persis(): void
    {
        $this->assertSame('Ahad', LetterDate::dayName('2026-09-27'));
        $this->assertSame("Jum'at", LetterDate::dayName('2026-09-25'));
        $this->assertSame('Sabtu', LetterDate::dayName('2026-09-26'));
    }

    public function test_di_luar_jangkauan_tabel_ditandai_perkiraan(): void
    {
        $hijri = LetterDate::hijri('2040-05-05');

        $this->assertTrue($hijri['estimated']);
        $this->assertSame(1462, $hijri['year']);
    }

    public function test_koreksi_kalender_langsung_dipakai(): void
    {
        HijriMonth::where(['hijri_year' => 1448, 'hijri_month' => 4])->update(['starts_on' => '2026-09-13']);

        $this->assertSame('12 Rabiul Akhir 1448 H', LetterDate::hijriText('2026-09-24'));
        $this->assertSame('30 Rabiul Awal 1448 H', LetterDate::hijriText('2026-09-12'));
    }

    public function test_draf_undangan_menyimpan_tanggal_kegiatan_dari_kalender(): void
    {
        $sekretaris = $this->userWithRole('sekretaris', ['surat.draft.create']);
        $undangan   = LetterType::create(['code' => 'C.6', 'name' => 'Surat Undangan', 'is_active' => true]);
        $tujuan     = LetterDestinationCode::create(['code' => 'JJ', 'name' => "Jajaran Jam'iyyah", 'is_active' => true]);
        $template   = LetterTemplate::create([
            'letter_type_id'    => $undangan->id,
            'name'              => 'Undangan Tautsiqul Jamiyah',
            'file_path'         => 'letter-templates/undangan.docx',
            'original_filename' => 'undangan.docx',
            'variables'         => ['tanggal_hijriyah', 'tanggal_masehi', 'hari_tanggal_kegiatan'],
            'is_active'         => true,
        ]);
        DB::table('organizational_periods')->insert([
            'name' => '2025-2027', 'start_date' => '2025-01-01', 'end_date' => '2027-12-31', 'is_active' => true,
        ]);

        $payload = [
            'letter_type_id'             => $undangan->id,
            'letter_destination_code_id' => $tujuan->id,
            'letter_template_id'         => $template->id,
            'letter_date'                => '2026-09-24',
            'subject'                    => 'Undangan Tautsiqul Jamiyah',
            'recipient_name'             => 'Seluruh Ketua PC Pemuda Persis',
        ];

        // Teks bebas tidak diterima lagi: tanggal kegiatan harus dari kalender
        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.draf.store'), $payload + ['variables_data' => [
                'hari_tanggal_kegiatan' => 'Ahad, 27 September 2026',
            ]])
            ->assertSessionHasErrors('variables_data.hari_tanggal_kegiatan');

        $this->actingAs($sekretaris)
            ->post(route('surat-keluar.draf.store'), $payload + ['variables_data' => [
                'hari_tanggal_kegiatan' => '2026-09-27',
            ]])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $letter = OutgoingLetter::firstOrFail();
        $this->assertSame('13 Rabiul Akhir 1448 H', $letter->variables_data['tanggal_hijriyah']);
        $this->assertSame('24 September 2026', $letter->variables_data['tanggal_masehi']);
        $this->assertSame('2026-09-27', $letter->variables_data['hari_tanggal_kegiatan']);

        $definition = LetterVariable::where('key', 'hari_tanggal_kegiatan')->firstOrFail();
        $this->assertSame(
            'Ahad, 27 September 2026 M/16 Rabiul Akhir 1448 H',
            $definition->displayValue($letter->variables_data['hari_tanggal_kegiatan'])
        );

        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.draf.show', $letter))
            ->assertOk()
            ->assertSee("Ahad, 27 September 2026 M/16 Rabiul Akhir 1448 H", false);
    }

    public function test_isian_lama_berupa_teks_bebas_tetap_ditampilkan(): void
    {
        $definition = LetterVariable::where('key', 'hari_tanggal_kegiatan')->firstOrFail();

        $this->assertSame('Sabtu-Ahad, 26-27 September', $definition->displayValue('Sabtu-Ahad, 26-27 September'));
    }

    public function test_endpoint_pratinjau_tanggal(): void
    {
        $this->actingAs($this->userWithRole('sekretaris'))
            ->getJson(route('surat-keluar.api.letter-date', ['date' => '2026-09-27']))
            ->assertOk()
            ->assertJson([
                'hari_tanggal' => 'Ahad, 27 September 2026 M/16 Rabiul Akhir 1448 H',
                'hijriah'      => '16 Rabiul Akhir 1448 H',
                'estimated'    => false,
            ]);
    }

    public function test_bidang_administrasi_mengoreksi_awal_bulan_dengan_panjang_bulan_wajar(): void
    {
        $admin = $this->userWithRole('bidang-administrasi');
        $rabiulAkhir = HijriMonth::where(['hijri_year' => 1448, 'hijri_month' => 4])->firstOrFail();

        $this->actingAs($admin)->get(route('surat-keluar.master.hijri-months.index', ['year' => 1448]))
            ->assertOk()
            ->assertSee('Rabiul Akhir 1448 H');

        // Rabiul Awal dimulai 14 Agustus: 13 September membuat Rabiul Awal 30 hari (sah)
        $this->actingAs($admin)
            ->put(route('surat-keluar.master.hijri-months.update', $rabiulAkhir), ['starts_on' => '2026-09-13'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-09-13', $rabiulAkhir->fresh()->starts_on->toDateString());

        // 14 September membuat Rabiul Awal 31 hari: ditolak
        $this->actingAs($admin)
            ->put(route('surat-keluar.master.hijri-months.update', $rabiulAkhir), ['starts_on' => '2026-09-14'])
            ->assertSessionHasErrors('starts_on');
        $this->assertSame('2026-09-13', $rabiulAkhir->fresh()->starts_on->toDateString());
    }

    public function test_tambah_bulan_berikutnya_menyambung_bulan_terakhir(): void
    {
        $admin = $this->userWithRole('bidang-administrasi');
        $last  = HijriMonth::orderByDesc('starts_on')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('surat-keluar.master.hijri-months.store'), [
                'starts_on' => $last->starts_on->copy()->addDays(29)->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $added = HijriMonth::orderByDesc('starts_on')->firstOrFail();
        $this->assertSame($last->hijri_month + 1, $added->hijri_month);
        $this->assertSame($last->hijri_year, $added->hijri_year);
    }

    public function test_sekretaris_dapat_mengubah_kalender_sedangkan_role_tanpa_permission_master_ditolak(): void
    {
        $sekretaris = $this->userWithRole('sekretaris');
        $rabiulAkhir = HijriMonth::where(['hijri_year' => 1448, 'hijri_month' => 4])->firstOrFail();

        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.master.hijri-months.index', ['year' => 1448]))
            ->assertOk()
            ->assertSee('Rabiul Akhir 1448 H');

        $this->actingAs($sekretaris)
            ->put(route('surat-keluar.master.hijri-months.update', $rabiulAkhir), ['starts_on' => '2026-09-13'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-09-13', $rabiulAkhir->fresh()->starts_on->toDateString());

        foreach (['ketua', 'superadmin', 'anggota'] as $forbiddenSlug) {
            $unauthorized = $this->userWithRole($forbiddenSlug);

            $this->actingAs($unauthorized)
                ->get(route('surat-keluar.master.hijri-months.index'))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->put(route('surat-keluar.master.hijri-months.update', $rabiulAkhir), ['starts_on' => '2026-09-13'])
                ->assertForbidden();
        }
    }
}
