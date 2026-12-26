<?php

namespace Tests\Feature\Kegiatan;

class ActivityMonitoringTest extends KegiatanTestCase
{
    public function test_only_active_ketua_can_access_activity_monitoring(): void
    {
        $this->get(route('kegiatan.monitoring.index'))->assertRedirect(route('login'));

        foreach (['anggota', 'sekretaris', 'bidang_administrasi', 'superadmin'] as $role) {
            $this->actingAs($this->member($role))
                ->get(route('kegiatan.monitoring.index'))
                ->assertForbidden();
        }

        $this->actingAs($this->member('ketua', ['is_active' => false]))
            ->get(route('kegiatan.monitoring.index'))
            ->assertForbidden();

        $this->actingAs($this->member('ketua'))
            ->get(route('kegiatan.monitoring.index'))
            ->assertOk()
            ->assertSee('Pemantauan Kegiatan');
    }

    public function test_ketua_sees_all_activity_statuses_without_management_actions(): void
    {
        $draft = $this->activity(['name' => 'Kegiatan Draf', 'status' => 'draft']);
        $cancelled = $this->activity([
            'name' => 'Kegiatan Batal',
            'status' => 'cancelled',
            'cancellation_reason' => 'Narasumber berhalangan',
        ]);
        $completed = $this->activity(['name' => 'Kegiatan Selesai', 'status' => 'completed']);
        $this->registration($completed, attributes: ['name' => 'Peserta Hadir']);

        $this->actingAs($this->member('ketua'))
            ->get(route('kegiatan.monitoring.index'))
            ->assertOk()
            ->assertSee('Kegiatan Draf')
            ->assertSee('Kegiatan Batal')
            ->assertSee('Kegiatan Selesai')
            ->assertSee('Narasumber berhalangan')
            ->assertSee('Lihat Rekap')
            ->assertDontSee(route('kegiatan.management.create'), false)
            ->assertDontSee(route('kegiatan.management.edit', $draft), false)
            ->assertDontSee(route('kegiatan.management.publish', $draft), false)
            ->assertDontSee(route('kegiatan.management.cancel.form', $cancelled), false);
    }

    public function test_ketua_can_filter_monitoring_by_status_and_search(): void
    {
        $draft = $this->activity(['name' => 'Kajian Draf Khusus', 'status' => 'draft']);
        $published = $this->activity(['name' => 'Kajian Terbit', 'status' => 'published']);

        $this->actingAs($this->member('ketua'))
            ->get(route('kegiatan.monitoring.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSee($draft->name)
            ->assertDontSee($published->name);

        $this->actingAs($this->member('ketua'))
            ->get(route('kegiatan.monitoring.index', ['search' => 'Terbit']))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee($draft->name);
    }

    public function test_ketua_dashboard_links_to_monitoring_and_reports(): void
    {
        $this->actingAs($this->member('ketua'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('kegiatan.monitoring.index'))
            ->assertSee(route('kegiatan.reports.index'))
            ->assertSee('Pemantauan Kegiatan')
            ->assertSee('Laporan Kegiatan');
    }
}
