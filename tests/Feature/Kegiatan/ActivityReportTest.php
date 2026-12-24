<?php

namespace Tests\Feature\Kegiatan;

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
        $this->registration($activity);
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
        $this->get(route('kegiatan.reports.show', 'rpt-02'))->assertOk()
            ->assertDontSee('RPT-')
            ->assertDontSee('Rekapitulasi Pendaftar Sementara')
            ->assertSee('Histori Keikutsertaan Anggota');
        $this->actingAs($this->member('anggota'));
        $this->get(route('kegiatan.index'))->assertOk()->assertDontSee('Laporan Kegiatan');
        $this->actingAs($this->member('ketua'));
        $this->get(route('kegiatan.reports.index'))->assertRedirect(route('kegiatan.reports.show', 'rpt-02'));
        $this->get(route('kegiatan.reports.show', 'rpt-02'))->assertOk()
            ->assertDontSee('Rekapitulasi Pendaftar Sementara')
            ->assertSee('Histori Keikutsertaan Anggota');
        $this->get(route('kegiatan.index'))->assertOk()->assertSee('Laporan Kegiatan');
    }

    public function test_activity_filter_uses_keyboard_search_combobox(): void
    {
        $activity = $this->activity(['name' => 'Kajian Pencarian Keyboard']);

        $this->actingAs($this->member('sekretaris'))
            ->get(route('kegiatan.reports.show', 'rpt-02'))
            ->assertOk()
            ->assertSee('Ketik nama kegiatan...')
            ->assertSee('role="combobox"', false)
            ->assertSee('aria-controls="activity-options"', false)
            ->assertSee('Kajian Pencarian Keyboard')
            ->assertDontSee('<select id="activity_id"', false);

        $this->actingAs($this->member('sekretaris'))
            ->get(route('kegiatan.reports.show', ['report' => 'rpt-02', 'activity_id' => $activity->id]))
            ->assertOk()
            ->assertSee('value="Kajian Pencarian Keyboard"', false)
            ->assertSee('name="activity_id" value="'.$activity->id.'"', false);
    }

    public function test_rpt01_filters_activity_branch_and_each_registration_status(): void
    {
        $activity = $this->activity();
        foreach (['registered', 'waitlisted', 'cancelled'] as $status) {
            $this->registration($activity, attributes: ['name' => $status.' Soreang', 'status' => $status, 'cancellation_reason' => $status === 'cancelled' ? 'Berhalangan hadir' : null]);
        }
        $this->registration($activity, attributes: ['name' => 'PC lain', 'asal_pc_code' => 'PC02']);
        $this->registration($this->activity(), attributes: ['name' => 'Kegiatan lain']);
        $this->actingAs($this->member('bidang_administrasi'));
        $filters = ['report' => 'rpt-01', 'activity_id' => $activity->id, 'branch_code' => 'PC01'];
        $this->get(route('kegiatan.reports.show', $filters))->assertOk()->assertSee('Berhalangan hadir')
            ->assertViewHas('totalRecords', 3)
            ->assertViewHas('statusCounts', fn ($counts) => (int) $counts['registered'] === 1 && (int) $counts['waitlisted'] === 1 && (int) $counts['cancelled'] === 1);
        foreach (['registered', 'waitlisted', 'cancelled'] as $status) {
            $this->get(route('kegiatan.reports.show', $filters + ['status' => $status]))->assertOk()
                ->assertViewHas('records', fn ($rows) => $rows->count() === 1 && $rows->first()->status === $status);
        }
    }

    public function test_rpt01_shows_activity_summary_then_paginated_participants_for_selected_activity(): void
    {
        $first = $this->activity(['name' => 'Kajian Pagi', 'start_datetime' => '2026-12-17 08:00:00']);
        $second = $this->activity(['name' => 'Kajian Sore', 'start_datetime' => '2026-12-17 13:00:00']);
        foreach ([
            ['name' => 'Ahmad Terdaftar', 'status' => 'registered'],
            ['name' => 'Budi Terdaftar', 'status' => 'registered'],
            ['name' => 'Citra Tunggu', 'status' => 'waitlisted'],
            ['name' => 'Dedi Batal', 'status' => 'cancelled', 'cancellation_reason' => 'Sakit'],
        ] as $attributes) {
            $this->registration($first, attributes: $attributes);
        }
        $this->registration($second, attributes: ['name' => 'Peserta Kegiatan Lain']);
        $this->actingAs($this->member('bidang_administrasi'));

        $this->get(route('kegiatan.reports.show', 'rpt-01'))
            ->assertOk()
            ->assertSee('Kajian Pagi')
            ->assertSee('Kajian Sore')
            ->assertSee('Lihat daftar peserta')
            ->assertSee('Total pendaftar mencakup seluruh status')
            ->assertDontSee('Dedi Batal')
            ->assertDontSee('Peserta Kegiatan Lain')
            ->assertViewHas('totalActivities', 2)
            ->assertViewHas('totalRecords', 5)
            ->assertViewHas('activitySummaries', function ($summaries) use ($first, $second): bool {
                $pagi = $summaries->firstWhere('id', $first->id);
                $sore = $summaries->firstWhere('id', $second->id);

                return (int) $pagi->registered_count === 2 && (int) $pagi->waitlisted_count === 1
                    && (int) $pagi->cancelled_count === 1 && (int) $pagi->total_registrations_count === 4
                    && (int) $sore->total_registrations_count === 1;
            });

        $this->get(route('kegiatan.reports.show', ['report' => 'rpt-01', 'activity_id' => $first->id]))
            ->assertOk()
            ->assertSee('Kajian Pagi')
            ->assertSee('Dedi Batal')
            ->assertSee('Sakit')
            ->assertDontSee('Peserta Kegiatan Lain')
            ->assertSee('Kembali ke rekap per kegiatan')
            ->assertViewHas('records', fn ($records) => $records->total() === 4)
            ->assertViewHas('selectedActivity', fn ($activity) => $activity->is($first));
    }

    public function test_report_date_filters_accept_and_display_day_month_year_format(): void
    {
        $activity = $this->activity(['name' => 'Kajian Januari', 'start_datetime' => '2027-01-09 13:00:00']);
        $this->registration($activity, attributes: ['name' => 'Peserta Januari']);
        $this->activity(['name' => 'Kajian Februari', 'start_datetime' => '2027-02-09 13:00:00']);
        $this->actingAs($this->member('bidang_administrasi'));

        $this->get(route('kegiatan.reports.show', ['report' => 'rpt-01', 'date_from' => '09/01/2027', 'date_to' => '09/01/2027']))
            ->assertOk()
            ->assertSee('Tanggal kegiatan mulai: 09/01/2027')
            ->assertSee('value="09/01/2027"', false)
            ->assertSee('placeholder="DD"', false)
            ->assertSee('placeholder="MM"', false)
            ->assertSee('placeholder="YYYY"', false)
            ->assertSee('aria-label="Buka kalender"', false)
            ->assertViewHas('filters', fn ($filters) => $filters['date_from'] === '2027-01-09' && $filters['date_to'] === '2027-01-09')
            ->assertViewHas('totalActivities', 1)
            ->assertViewHas('activitySummaries', fn ($summaries) => $summaries->total() === 1 && $summaries->first()->is($activity))
            ->assertViewHas('totalRecords', 1);

        $this->get(route('kegiatan.reports.show', ['report' => 'rpt-03', 'date_from' => '09/01/2027', 'date_to' => '09/01/2027']))
            ->assertOk()
            ->assertSee('Peserta Januari')
            ->assertSee('Tanggal sesi awal: 09/01/2027')
            ->assertSee('value="09/01/2027"', false);
    }

    public function test_invalid_day_month_year_date_filter_is_rejected(): void
    {
        $this->actingAs($this->member('bidang_administrasi'));

        $this->getJson(route('kegiatan.reports.show', ['report' => 'rpt-03', 'date_from' => '31/02/2027']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_from' => 'Tanggal harus menggunakan format dd/mm/yyyy.']);
        $this->getJson(route('kegiatan.reports.show', ['report' => 'rpt-03', 'date_from' => '09/01/2027', 'date_to' => '08/01/2027']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('date_to');
    }

    public function test_rpt01_pdf_groups_participants_by_activity(): void
    {
        $first = $this->activity(['name' => 'Kajian Pagi', 'start_datetime' => '2026-12-17 08:00:00']);
        $second = $this->activity(['name' => 'Kajian Sore', 'start_datetime' => '2026-12-17 13:00:00']);
        $this->registration($first, attributes: ['name' => 'Peserta Pagi']);
        $this->registration($second, attributes: ['name' => 'Peserta Sore']);
        $data = app(ActivityReportService::class)->generate('rpt-01', [], true);
        $html = view('kegiatan.reports.pdf', $data)->render();

        $this->assertCount(2, $data['activitySummaries']);
        $this->assertStringContainsString('1. Kajian Sore', $html);
        $this->assertStringContainsString('2. Kajian Pagi', $html);
        $this->assertStringContainsString('Peserta Pagi', $html);
        $this->assertStringContainsString('Peserta Sore', $html);
    }

    public function test_rpt02_counts_each_session_and_pc_without_treating_missing_attendance_as_absent(): void
    {
        $activity = $this->activity(['status' => 'completed', 'start_datetime' => '2026-12-05 09:00:00']);
        $offline = $activity->sessions()->first();
        $online = $activity->sessions()->create(['name' => 'Diskusi daring', 'mode' => 'online', 'start_datetime' => '2026-12-06 19:00:00']);
        $activity->evaluation()->create(['highlights' => 'Materi kepemimpinan', 'organization_evaluation' => 'Ruang perlu diperluas.']);
        $first = $this->registration($activity);
        $second = $this->registration($activity);
        $third = $this->registration($activity);
        $this->registration($activity, attributes: ['status' => 'cancelled']);
        $this->registration($activity, attributes: ['status' => 'waitlisted']);
        $this->registration($activity, attributes: ['asal_pc_code' => 'PC02']);
        $offline->attendances()->create(['activity_registration_id' => $first->id, 'status' => 'present']);
        $offline->attendances()->create(['activity_registration_id' => $second->id, 'status' => 'absent']);
        $online->attendances()->create(['activity_registration_id' => $third->id, 'status' => 'present']);
        $this->activity(['name' => 'Tanggal Lain', 'start_datetime' => '2026-11-05']);
        $filters = ['report' => 'rpt-02', 'department_id' => $activity->department_id, 'branch_code' => 'PC01', 'date_from' => '2026-12-05', 'date_to' => '2026-12-06'];
        $this->actingAs($this->member('sekretaris'))->get(route('kegiatan.reports.show', $filters))->assertOk()
            ->assertSee('Materi kepemimpinan')->assertSee('Ruang perlu diperluas.')->assertDontSee('Evaluasi kepesertaan')
            ->assertViewHas('totalRecords', 2)
            ->assertViewHas('summaries', function ($summaries) use ($offline, $online): bool {
                $row = $summaries->get($offline->id)->sole();
                $other = $summaries->get($online->id)->sole();

                return (int) $row->registered_count === 3 && (int) $row->present_count === 1
                    && (int) $row->absent_count === 1 && (int) $row->pending_count === 1
                    && (int) $other->present_count === 1 && (int) $other->pending_count === 2;
            });
    }

    public function test_rpt03_groups_sessions_by_member_and_supports_drill_down_filters(): void
    {
        $activity = $this->activity(['status' => 'completed', 'start_datetime' => '2026-11-05 09:00:00']);
        $session = $activity->sessions()->create(['name' => 'Sesi Desember', 'mode' => 'online', 'start_datetime' => '2026-12-05 23:59:59']);
        $created = [];
        foreach (['present', 'absent', 'pending'] as $status) {
            $member = $this->member('anggota', ['name' => 'Raka '.$status, 'npa' => 'NPA-RAKA-'.$status]);
            $registration = $this->registration($activity, $member);
            if ($status !== 'pending') {
                $session->attendances()->create(['activity_registration_id' => $registration->id, 'status' => $status]);
            }
            $created[$status] = $member;
        }
        $this->registration($activity, attributes: ['name' => 'Raka Batal', 'status' => 'cancelled']);
        $this->registration($activity, attributes: ['name' => 'Raka Tunggu', 'status' => 'waitlisted']);
        $this->registration($activity, attributes: ['name' => 'Raka PC Lain', 'asal_pc_code' => 'PC02']);
        $this->actingAs($this->member('sekretaris'));
        foreach (['Raka', 'NPA-RAKA'] as $term) {
            $this->get(route('kegiatan.reports.show', [
                'report' => 'rpt-03', 'member' => $term, 'branch_code' => 'PC01', 'date_from' => '2026-12-05', 'date_to' => '2026-12-05',
            ]))->assertOk()
                ->assertSee('Raka present')
                ->assertSee('Raka absent')
                ->assertSee('Raka pending')
                ->assertDontSee('Raka Batal')
                ->assertDontSee('Raka Tunggu')
                ->assertDontSee('Raka PC Lain')
                ->assertDontSee('Sesi Desember')
                ->assertSee('Lihat riwayat')
                ->assertViewHas('isMemberDetail', false)
                ->assertViewHas('records', function ($rows): bool {
                    return $rows->total() === 3
                        && $rows->getCollection()->every(fn ($row): bool => (int) $row->activity_count === 1 && (int) $row->session_count === 1);
                });
        }

        $this->get(route('kegiatan.reports.show', [
            'report' => 'rpt-03', 'member_id' => $created['present']->id, 'branch_code' => 'PC01',
            'date_from' => '2026-12-05', 'date_to' => '2026-12-05',
        ]))->assertOk()
            ->assertSee('Sesi Desember')
            ->assertSee('Online')
            ->assertSee('Hadir')
            ->assertSee('Kembali ke daftar anggota')
            ->assertViewHas('isMemberDetail', true)
            ->assertViewHas('records',
                fn ($rows) => $rows->count() === 1 && $rows->pluck('attendance_status')->all() === ['present']);

        $export = app(ActivityReportService::class)->generate('rpt-03', [
            'member_id' => $created['present']->id, 'branch_code' => 'PC01',
            'date_from' => '2026-12-05', 'date_to' => '2026-12-05',
        ], true);
        $html = view('kegiatan.reports.pdf', $export)->render();
        $this->assertStringContainsString('Raka present', $html);
        $this->assertStringContainsString('Sesi Desember', $html);
    }

    public function test_exports_use_same_filters_but_include_all_pages_for_all_reports(): void
    {
        $activity = $this->activity();
        foreach (range(1, 23) as $number) {
            $this->registration($activity, attributes: ['name' => sprintf('Peserta %02d', $number)]);
        }
        $this->registration($this->activity(), attributes: ['name' => 'Di luar filter', 'asal_pc_code' => 'PC02']);
        $service = app(ActivityReportService::class);
        $filters = ['activity_id' => $activity->id, 'branch_code' => 'PC01'];
        foreach (['rpt-01', 'rpt-03'] as $report) {
            $screen = $service->generate($report, $filters);
            $export = $service->generate($report, $filters, true);
            $this->assertCount(20, $screen['records']);
            $this->assertCount(23, $export['records']);
            $html = view('kegiatan.reports.pdf', $export)->render();
            $this->assertStringNotContainsString('RPT-', $html);
            $this->assertStringContainsString('Peserta 23', $html);
            $this->assertStringNotContainsString('Di luar filter', $html);
        }
        foreach (range(2, 23) as $number) {
            $activity->sessions()->create(['name' => 'Sesi '.$number, 'mode' => 'offline', 'start_datetime' => $activity->start_datetime]);
        }
        $this->assertCount(20, $service->generate('rpt-02', $filters)['records']);
        $export = $service->generate('rpt-02', $filters, true);
        $this->assertCount(23, $export['records']);
        $this->assertCount(23, $export['summaries']);
    }

    public function test_invalid_filters_are_rejected_on_preview_and_export(): void
    {
        $this->actingAs($this->member('bidang_administrasi'));
        foreach (['kegiatan.reports.show', 'kegiatan.reports.pdf'] as $route) {
            $this->getJson(route($route, ['report' => 'rpt-02', 'date_from' => '2026-12-07', 'date_to' => '2026-12-01']))->assertUnprocessable()->assertJsonValidationErrors('date_to');
            $this->getJson(route($route, ['report' => 'rpt-01', 'branch_code' => 'INVALID', 'activity_id' => 9999, 'status' => 'present']))->assertUnprocessable()->assertJsonValidationErrors(['branch_code', 'activity_id', 'status']);
            $this->getJson(route($route, ['report' => 'rpt-03', 'date_from' => 'yesterday']))->assertUnprocessable()->assertJsonValidationErrors('date_from');
            $this->getJson(route($route, ['report' => 'rpt-03', 'member_id' => 999999]))->assertUnprocessable()->assertJsonValidationErrors('member_id');
        }
    }

    public function test_no_data_and_missing_evaluation_are_shown_honestly_and_text_is_escaped(): void
    {
        $activity = $this->activity(['name' => '<script>alert(1)</script>']);
        $this->actingAs($this->member('bidang_administrasi'));
        $this->get(route('kegiatan.reports.show', 'rpt-01'))->assertOk()->assertSee('Tidak ada pendaftar yang sesuai filter.');
        $this->get(route('kegiatan.reports.show', 'rpt-02'))->assertOk()
            ->assertSee('Evaluasi penyelenggaraan belum diisi.')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('kegiatan.reports.show', 'rpt-03'))->assertOk()->assertSee('Tidak ada anggota dengan riwayat kehadiran yang sesuai filter.');
        $html = view('kegiatan.reports.pdf', app(ActivityReportService::class)->generate('rpt-02', ['activity_id' => $activity->id], true))->render();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
