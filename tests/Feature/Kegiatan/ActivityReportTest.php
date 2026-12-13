<?php

namespace Tests\Feature\Kegiatan;

use Modules\Kegiatan\Models\Department;
use Modules\Kegiatan\Services\ActivityReportService;
use PHPUnit\Framework\Attributes\DataProvider;

class ActivityReportTest extends KegiatanTestCase
{
    public static function accessMatrix(): array
    {
        return [
            ['anggota', []], ['superadmin', []],
            ['sekretaris', ['rpt-02', 'rpt-03']], ['ketua', ['rpt-02', 'rpt-03']],
            ['bidang_administrasi', ['rpt-01', 'rpt-02', 'rpt-03']],
        ];
    }

    #[DataProvider('accessMatrix')]
    public function test_report_access_is_enforced_on_html_and_pdf(string $role, array $allowed): void
    {
        $activity = $this->activity(['status' => 'completed']);
        $this->registration($activity, attributes: ['attendance_status' => 'present']);
        $this->actingAs($this->member($role));

        foreach (array_keys(ActivityReportService::TITLES) as $report) {
            foreach (['kegiatan.reports.show', 'kegiatan.reports.pdf'] as $route) {
                $response = $this->get(route($route, $report));
                if (in_array($report, $allowed, true)) {
                    $response->assertOk();
                    if ($route === 'kegiatan.reports.pdf') {
                        $response->assertHeader('content-type', 'application/pdf');
                        $this->assertStringStartsWith('%PDF-', $response->getContent());
                        $this->assertStringContainsString('attachment;', $response->headers->get('content-disposition'));
                    }
                } else {
                    $response->assertForbidden();
                }
            }
        }
    }

    public function test_guests_and_inactive_officers_cannot_access_reports(): void
    {
        $this->get(route('kegiatan.reports.index'))->assertRedirect(route('login'));
        foreach (['kegiatan.reports.show', 'kegiatan.reports.pdf'] as $route) {
            $this->get(route($route, 'rpt-01'))->assertRedirect(route('login'));
        }
        $this->actingAs($this->member('bidang_administrasi', ['is_active' => false]));
        $this->get(route('kegiatan.reports.index'))->assertForbidden();
        $this->get(route('kegiatan.reports.pdf', 'rpt-02'))->assertForbidden();
    }

    public function test_report_menu_respects_access_matrix(): void
    {
        $this->actingAs($this->member('sekretaris'));
        $this->get(route('kegiatan.reports.index'))->assertRedirect(route('kegiatan.reports.show', 'rpt-02'));
        $this->get(route('kegiatan.reports.show', 'rpt-02'))->assertOk()->assertDontSee('RPT-01')->assertSee('RPT-03');
        $this->actingAs($this->member('anggota'));
        $this->get(route('kegiatan.index'))->assertOk()->assertDontSee('Laporan Kegiatan');
    }

    public function test_rpt01_filters_activity_branch_and_status_and_shows_cancellation_reason(): void
    {
        $activity = $this->activity();
        $active = $this->registration($activity, attributes: ['name' => 'Aktif Soreang']);
        $cancelled = $this->registration($activity, attributes: ['name' => 'Batal Soreang', 'status' => 'cancelled', 'cancellation_reason' => 'Ada agenda keluarga']);
        $this->registration($activity, attributes: ['name' => 'Peserta Lokasi', 'registration_source' => 'on_site']);
        $this->registration($activity, attributes: ['name' => 'Peserta Banjaran', 'asal_pc_code' => 'PC02']);
        $this->registration($this->activity(), attributes: ['name' => 'Acara Lain']);
        $this->actingAs($this->member('bidang_administrasi'));
        $filters = ['report' => 'rpt-01', 'activity_id' => $activity->id, 'branch_code' => 'PC01'];

        $this->get(route('kegiatan.reports.show', $filters))->assertOk()
            ->assertSee('Aktif Soreang')->assertSee('Batal Soreang')->assertSee('Ada agenda keluarga')
            ->assertDontSee('Peserta Banjaran')->assertDontSee('Peserta Lokasi')->assertDontSee('Acara Lain')
            ->assertViewHas('activeCount', 1);
        $this->get(route('kegiatan.reports.show', $filters + ['status' => 'cancelled']))->assertOk()
            ->assertViewHas('records', fn ($rows) => $rows->pluck('id')->all() === [$cancelled->id]);
        $this->get(route('kegiatan.reports.show', $filters + ['status' => 'registered']))->assertOk()
            ->assertViewHas('records', fn ($rows) => $rows->pluck('id')->all() === [$active->id]);
    }

    public function test_rpt02_compares_online_and_actual_attendance_and_includes_evaluation(): void
    {
        $activity = $this->activity(['status' => 'completed', 'start_datetime' => '2026-12-05 09:00:00']);
        $activity->evaluation()->create([
            'highlights' => 'Materi kepemimpinan', 'organization_evaluation' => 'Ruang perlu diperluas.',
            'participant_evaluation' => 'Diskusi peserta aktif.',
        ]);
        $this->registration($activity, attributes: ['attendance_status' => 'present']);
        $this->registration($activity, attributes: ['attendance_status' => 'present', 'registration_source' => 'on_site']);
        $this->registration($activity, attributes: ['attendance_status' => 'absent']);
        $this->registration($activity);
        $this->registration($activity, attributes: ['attendance_status' => 'present', 'status' => 'cancelled']);
        $this->registration($activity, attributes: ['attendance_status' => 'present', 'asal_pc_code' => 'PC02']);
        $otherDepartment = Department::create(['name' => 'Kaderisasi', 'slug' => 'kaderisasi', 'is_active' => true]);
        $this->activity(['department_id' => $otherDepartment->id, 'name' => 'Bidang Lain', 'start_datetime' => '2026-12-05']);
        $this->activity(['name' => 'Tanggal Lain', 'start_datetime' => '2026-11-05']);
        $filters = ['department_id' => $activity->department_id, 'branch_code' => 'PC01', 'date_from' => '2026-12-05', 'date_to' => '2026-12-05'];
        $this->actingAs($this->member('ketua'));

        $this->get(route('kegiatan.reports.show', ['report' => 'rpt-02'] + $filters))->assertOk()
            ->assertSee('Materi kepemimpinan')->assertSee('Ruang perlu diperluas.')->assertSee('Diskusi peserta aktif.')
            ->assertViewHas('records', fn ($rows) => $rows->pluck('id')->all() === [$activity->id])
            ->assertViewHas('summaries', function ($summaries) use ($activity): bool {
                $row = $summaries->get($activity->id)->sole();

                return (int) $row->online_count === 3 && (int) $row->present_count === 2
                    && (int) $row->absent_count === 1 && (int) $row->pending_count === 1;
            });
    }

    public function test_rpt03_contains_only_present_members_matching_name_npa_branch_and_dates(): void
    {
        $activity = $this->activity(['status' => 'completed', 'start_datetime' => '2026-12-05 23:59:59']);
        $member = $this->member(attributes: ['name' => 'Raka Uji', 'npa' => 'NPA-RAKA']);
        $present = $this->registration($activity, $member, ['attendance_status' => 'present']);
        $this->registration($activity, attributes: ['name' => 'Tidak Hadir Raka', 'attendance_status' => 'absent']);
        $this->registration($activity, attributes: ['name' => 'Pending Raka']);
        $this->registration($activity, attributes: ['name' => 'Batal Raka', 'attendance_status' => 'present', 'status' => 'cancelled']);
        $this->registration($activity, attributes: ['name' => 'Raka PC Lain', 'asal_pc_code' => 'PC02', 'attendance_status' => 'present']);
        $this->registration($this->activity(['start_datetime' => '2026-11-05']), $member, ['attendance_status' => 'present']);
        $this->actingAs($this->member('sekretaris'));
        foreach (['Raka', 'NPA-RAKA'] as $term) {
            $this->get(route('kegiatan.reports.show', [
                'report' => 'rpt-03', 'member' => $term, 'branch_code' => 'PC01', 'date_from' => '2026-12-05', 'date_to' => '2026-12-05',
            ]))->assertOk()->assertViewHas('records', fn ($rows) => $rows->pluck('id')->all() === [$present->id]);
        }
    }

    public function test_exports_use_same_filters_but_include_all_pages(): void
    {
        $activity = $this->activity();
        foreach (range(1, 23) as $number) {
            $this->registration($activity, attributes: ['name' => sprintf('Peserta %02d', $number), 'attendance_status' => 'present']);
        }
        $this->registration($this->activity(), attributes: ['name' => 'Di luar filter']);
        $service = app(ActivityReportService::class);
        $filters = ['activity_id' => $activity->id, 'branch_code' => 'PC01'];
        $screen = $service->generate('rpt-01', $filters);
        $export = $service->generate('rpt-01', $filters, true);
        $this->assertCount(20, $screen['records']);
        $this->assertCount(23, $export['records']);
        $this->assertSame($screen['activeCount'], $export['activeCount']);
        $html = view('kegiatan.reports.pdf', $export)->render();
        $this->assertStringContainsString('Peserta 23', $html);
        $this->assertStringNotContainsString('Di luar filter', $html);
        $this->actingAs($this->member('bidang_administrasi'))->get(route('kegiatan.reports.pdf', ['report' => 'rpt-01'] + $filters))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_invalid_filters_are_rejected_on_preview_and_export(): void
    {
        $this->actingAs($this->member('bidang_administrasi'));
        foreach (['kegiatan.reports.show', 'kegiatan.reports.pdf'] as $route) {
            $this->getJson(route($route, ['report' => 'rpt-02', 'date_from' => '2026-12-07', 'date_to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('date_to');
            $this->getJson(route($route, ['report' => 'rpt-01', 'branch_code' => 'INVALID', 'activity_id' => 9999, 'status' => 'present']))->assertUnprocessable()->assertJsonValidationErrors(['branch_code', 'activity_id', 'status']);
            $this->getJson(route($route, ['report' => 'rpt-03', 'date_from' => 'yesterday']))->assertUnprocessable()->assertJsonValidationErrors('date_from');
        }
    }

    public function test_no_data_and_missing_evaluation_are_shown_honestly_and_text_is_escaped(): void
    {
        $activity = $this->activity(['name' => '<script>alert(1)</script>']);
        $this->actingAs($this->member('bidang_administrasi'));
        $this->get(route('kegiatan.reports.show', 'rpt-01'))->assertOk()->assertSee('Tidak ada pendaftar yang sesuai filter.');
        $this->get(route('kegiatan.reports.show', 'rpt-02'))->assertOk()
            ->assertSee('Evaluasi penyelenggaraan belum diisi.')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('kegiatan.reports.show', 'rpt-03'))->assertOk()->assertSee('Tidak ada riwayat kehadiran yang sesuai filter.');
        $html = view('kegiatan.reports.pdf', app(ActivityReportService::class)->generate('rpt-02', ['activity_id' => $activity->id], true))->render();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
