<?php

namespace Tests\Feature\SuratKeluar;

use App\Models\User;
use Database\Seeders\OrganizationalPeriodSeeder;
use Database\Seeders\ProvincialBranchSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SharedCore\Models\OrganizationalPeriod;
use Modules\SharedCore\Models\Role;
use Modules\SuratKeluar\Models\LetterApprovalLog;
use Modules\SuratKeluar\Models\LetterDestinationCode;
use Modules\SuratKeluar\Models\LetterType;
use Modules\SuratKeluar\Models\OutgoingLetter;
use Tests\TestCase;

class LetterRecapAndApprovalLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ProvincialBranchSeeder::class);
        $this->seed(RolePermissionSeeder::class);
        $this->seed(OrganizationalPeriodSeeder::class);
    }

    private function createUserWithRole(string $roleSlug): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $user->roles()->attach($role->id, [
            'period_id'   => OrganizationalPeriod::active()?->id,
            'assigned_by' => $user->id,
            'assigned_at' => now(),
        ]);

        return $user;
    }

    private function seedSampleLetters(User $sekretaris, User $ketua): array
    {
        $period = OrganizationalPeriod::active();
        $undangan = LetterType::create(['code' => 'C.6', 'name' => 'Undangan', 'is_active' => true]);
        $tugas = LetterType::create(['code' => 'C.2', 'name' => 'Surat Tugas', 'is_active' => true]);
        $dest = LetterDestinationCode::create(['code' => 'JJ', 'name' => 'Jajaran Jamiyyah', 'is_active' => true]);

        $letterApproved = OutgoingLetter::create([
            'organizational_period_id'   => $period->id,
            'letter_type_id'             => $undangan->id,
            'letter_destination_code_id' => $dest->id,
            'created_by'                 => $sekretaris->id,
            'approved_by'                => $ketua->id,
            'sequence_number'            => 1,
            'letter_number'              => '001/I.2/JJ-C.6/XI/2026',
            'letter_date'                => '2026-11-10',
            'subject'                    => 'Undangan Rapat Kerja Daerah',
            'recipient_name'             => 'Seluruh PC Pemuda Persis',
            'body'                       => 'Isi undangan rapat kerja.',
            'status'                     => 'approved',
            'submitted_at'               => '2026-11-09 10:00:00',
            'approved_at'                => '2026-11-10 14:30:00',
        ]);

        $letterRevision = OutgoingLetter::create([
            'organizational_period_id'   => $period->id,
            'letter_type_id'             => $tugas->id,
            'letter_destination_code_id' => $dest->id,
            'created_by'                 => $sekretaris->id,
            'letter_date'                => '2026-12-05',
            'subject'                    => 'Surat Tugas Delegasi Musda',
            'recipient_name'             => 'Pengurus Bidang Kaderisasi',
            'body'                       => 'Isi surat tugas delegasi.',
            'status'                     => 'revision_needed',
            'submitted_at'               => '2026-12-04 09:00:00',
        ]);

        LetterApprovalLog::create([
            'outgoing_letter_id' => $letterApproved->id,
            'user_id'            => $ketua->id,
            'action'             => 'approved',
            'from_status'        => 'pending_approval',
            'to_status'          => 'approved',
            'notes'              => 'Disetujui untuk segera dikirim.',
            'created_at'         => '2026-11-10 14:30:00',
        ]);

        LetterApprovalLog::create([
            'outgoing_letter_id' => $letterRevision->id,
            'user_id'            => $ketua->id,
            'action'             => 'revision_requested',
            'from_status'        => 'pending_approval',
            'to_status'          => 'revision_needed',
            'notes'              => 'Lengkapi daftar nama delegasi.',
            'created_at'         => '2026-12-05 16:00:00',
        ]);

        return compact('undangan', 'tugas', 'letterApproved', 'letterRevision');
    }

    public function test_recap_and_pdf_render_cleanly_when_outgoing_letters_table_is_empty(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');

        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.rekap.index'))
            ->assertOk()
            ->assertSee('Belum ada data surat keluar yang cocok dengan filter ini.');

        $pdf = $this->actingAs($sekretaris)
            ->get(route('surat-keluar.rekap.pdf'));

        $pdf->assertOk();
        $pdf->assertHeader('Content-Type', 'application/pdf');

        $csv = $this->actingAs($sekretaris)
            ->get(route('surat-keluar.rekap.csv'));

        $csv->assertOk();
        $csv->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $content = $csv->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('"Nomor Surat"', $content);
    }

    public function test_sekretaris_and_ketua_can_view_and_filter_recap_and_summary(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $data = $this->seedSampleLetters($sekretaris, $ketua);

        $this->actingAs($sekretaris)
            ->get(route('surat-keluar.rekap.index', [
                'month'          => 11,
                'year'           => 2026,
                'letter_type_id' => $data['undangan']->id,
            ]))
            ->assertOk()
            ->assertSee('Undangan Rapat Kerja Daerah')
            ->assertDontSee('Surat Tugas Delegasi Musda')
            ->assertSee('C.6');

        $this->actingAs($ketua)
            ->get(route('surat-keluar.rekap.index', ['status' => 'revision_needed']))
            ->assertOk()
            ->assertSee('Surat Tugas Delegasi Musda')
            ->assertDontSee('Undangan Rapat Kerja Daerah');
    }

    public function test_sekretaris_and_ketua_can_export_filtered_recap_pdf(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $data = $this->seedSampleLetters($sekretaris, $ketua);

        $response = $this->actingAs($sekretaris)
            ->get(route('surat-keluar.rekap.pdf', ['letter_type_id' => $data['undangan']->id]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        $ketuaResponse = $this->actingAs($ketua)
            ->get(route('surat-keluar.rekap.pdf'));

        $ketuaResponse->assertOk();
        $ketuaResponse->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_sekretaris_and_ketua_can_export_filtered_csv_with_safe_formatting(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $data = $this->seedSampleLetters($sekretaris, $ketua);

        // Uji sanitasi formula CSV/Excel agar karakter awal = tidak dieksekusi di spreadsheet.
        $data['letterApproved']->update(['subject' => '=SUM(A1:A2) Undangan Rapat']);

        $response = $this->actingAs($sekretaris)
            ->get(route('surat-keluar.rekap.csv', ['letter_type_id' => $data['undangan']->id]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $body = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('REKAPITULASI SURAT KELUAR - PD PEMUDA PERSIS KAB. BANDUNG', $body);
        $this->assertStringContainsString('No;"Nomor Surat";Periode;"Kode Tujuan";"Jenis Surat";Perihal;"Pihak Tujuan";"Tanggal Surat";"Tanggal Disetujui";Status', $body);
        $this->assertStringContainsString('001/I.2/JJ-C.6/XI/2026', $body);
        $this->assertStringContainsString("'=SUM(A1:A2) Undangan Rapat", $body);
        $this->assertStringNotContainsString('Surat Tugas Delegasi Musda', $body);

        $this->actingAs($ketua)
            ->get(route('surat-keluar.rekap.csv'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_recap_excel_export_produces_valid_styled_xlsx_with_merges_and_filters(): void
    {
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $data = $this->seedSampleLetters($sekretaris, $ketua);

        $data['letterApproved']->update(['subject' => '=HYPERLINK("http://bad") Undangan Rapat']);

        $response = $this->actingAs($sekretaris)
            ->get(route('surat-keluar.rekap.excel', ['letter_type_id' => $data['undangan']->id]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $binary = $response->getContent();
        $this->assertStringStartsWith('PK', $binary);

        $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
        file_put_contents($tmp, $binary);

        try {
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($tmp) === true);

            $sheet1 = $zip->getFromName('xl/worksheets/sheet1.xml');
            $sheet2 = $zip->getFromName('xl/worksheets/sheet2.xml');
            $styles = $zip->getFromName('xl/styles.xml');
            $zip->close();

            $this->assertIsString($sheet1);
            $this->assertIsString($sheet2);
            $this->assertIsString($styles);

            $this->assertStringContainsString('REKAPITULASI SURAT KELUAR', $sheet1);
            $this->assertStringContainsString('<mergeCell ref="A1:J1"/>', $sheet1);
            $this->assertStringContainsString('<mergeCell ref="A2:J2"/>', $sheet1);
            $this->assertStringContainsString('<mergeCell ref="A3:J3"/>', $sheet1);
            $this->assertStringContainsString('001/I.2/JJ-C.6/XI/2026', $sheet1);
            $this->assertStringContainsString('&apos;=HYPERLINK(', $sheet1);
            $this->assertStringNotContainsString('Surat Tugas Delegasi Musda', $sheet1);
            $this->assertStringContainsString('RINGKASAN SURAT KELUAR PER JENIS', $sheet2);
            $this->assertStringContainsString('SUM(D5:D', $sheet2);
        } finally {
            @unlink($tmp);
        }

        $this->actingAs($ketua)
            ->get(route('surat-keluar.rekap.excel'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_authorization_matrix_for_recap_pdf_and_approval_logs_ac18(): void
    {
        $admin = $this->createUserWithRole('superadmin');
        $bidangAdmin = $this->createUserWithRole('bidang_administrasi');
        $anggota = $this->createUserWithRole('anggota');
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');

        // Bidang Administrasi dan Anggota tidak boleh akses rekap, ekspor PDF, maupun log persetujuan.
        foreach ([$bidangAdmin, $anggota] as $blocked) {
            $this->actingAs($blocked)->get(route('surat-keluar.rekap.index'))->assertForbidden();
            $this->actingAs($blocked)->get(route('surat-keluar.rekap.pdf'))->assertForbidden();
            $this->actingAs($blocked)->get(route('surat-keluar.rekap.excel'))->assertForbidden();
            $this->actingAs($blocked)->get(route('surat-keluar.rekap.csv'))->assertForbidden();
            $this->actingAs($blocked)->get(route('surat-keluar.approval-logs.index'))->assertForbidden();
        }

        // Admin tidak boleh akses rekap maupun ekspor PDF/Excel/CSV, tetapi boleh melihat log persetujuan (AC-18 & RPT-03).
        $this->actingAs($admin)->get(route('surat-keluar.rekap.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('surat-keluar.rekap.pdf'))->assertForbidden();
        $this->actingAs($admin)->get(route('surat-keluar.rekap.excel'))->assertForbidden();
        $this->actingAs($admin)->get(route('surat-keluar.rekap.csv'))->assertForbidden();
        $this->actingAs($admin)->get(route('surat-keluar.approval-logs.index'))->assertOk();

        // Sekretaris & Ketua PD boleh mengakses log persetujuan.
        $this->actingAs($sekretaris)->get(route('surat-keluar.approval-logs.index'))->assertOk();
        $this->actingAs($ketua)->get(route('surat-keluar.approval-logs.index'))->assertOk();
    }

    public function test_approval_logs_support_date_range_and_action_filtering(): void
    {
        $admin = $this->createUserWithRole('superadmin');
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $this->seedSampleLetters($sekretaris, $ketua);

        $this->actingAs($admin)
            ->get(route('surat-keluar.approval-logs.index', [
                'date_from' => '2026-12-01',
                'date_to'   => '2026-12-31',
                'action'    => 'revision_requested',
            ]))
            ->assertOk()
            ->assertSee('Lengkapi daftar nama delegasi.')
            ->assertDontSee('Disetujui untuk segera dikirim.');
    }

    public function test_dashboards_and_sidebar_expose_recap_and_approval_log_links_by_role(): void
    {
        $admin = $this->createUserWithRole('superadmin');
        $sekretaris = $this->createUserWithRole('sekretaris');
        $ketua = $this->createUserWithRole('ketua');
        $bidangAdmin = $this->createUserWithRole('bidang_administrasi');

        $this->actingAs($sekretaris)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('surat-keluar.rekap.index'))
            ->assertSee(route('surat-keluar.approval-logs.index'));

        $this->actingAs($ketua)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('surat-keluar.rekap.index'))
            ->assertSee(route('surat-keluar.approval-logs.index'));

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('surat-keluar.approval-logs.index'))
            ->assertDontSee(route('surat-keluar.rekap.index'));

        $this->actingAs($bidangAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('surat-keluar.rekap.index'))
            ->assertDontSee(route('surat-keluar.approval-logs.index'));
    }
}
