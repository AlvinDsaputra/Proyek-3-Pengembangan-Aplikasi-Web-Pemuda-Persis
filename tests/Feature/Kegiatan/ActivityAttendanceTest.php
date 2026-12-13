<?php

namespace Tests\Feature\Kegiatan;

use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Kegiatan\Models\ActivitySessionAttendance;

class ActivityAttendanceTest extends KegiatanTestCase
{
    public function test_only_active_administration_officers_can_view_and_save_attendance(): void
    {
        $activity = $this->activity();
        $session = $activity->sessions()->first();
        $this->get(route('kegiatan.attendance.index'))->assertRedirect(route('login'));
        $this->put(route('kegiatan.attendance.update', $session))->assertRedirect(route('login'));
        foreach (['anggota', 'sekretaris', 'ketua', 'superadmin'] as $role) {
            $this->actingAs($this->member($role));
            $this->get(route('kegiatan.attendance.index'))->assertForbidden();
            $this->get(route('kegiatan.attendance.edit', $session))->assertForbidden();
            $this->put(route('kegiatan.attendance.update', $session))->assertForbidden();
            $this->get(route('kegiatan.index'))->assertDontSee('Presensi Kegiatan');
        }
        $this->actingAs($this->member('bidang_administrasi', ['is_active' => false]))->get(route('kegiatan.attendance.index'))->assertForbidden();
        $this->actingAs($this->member('bidang_administrasi'))->get(route('kegiatan.attendance.index'))->assertOk()->assertSee('Presensi Kegiatan');
    }

    public function test_offline_and_online_sessions_are_recorded_separately_with_audit_information(): void
    {
        $activity = $this->activity();
        $offline = $activity->sessions()->first();
        $online = $activity->sessions()->create(['name' => 'Sesi online', 'mode' => 'online', 'start_datetime' => $activity->start_datetime->addDay()]);
        $first = $this->registration($activity);
        $pending = $this->registration($activity);
        $waiting = $this->registration($activity, attributes: ['status' => 'waitlisted', 'name' => 'Nama Daftar Tunggu']);
        $officer = $this->member('bidang_administrasi');
        $this->actingAs($officer)->get(route('kegiatan.attendance.edit', $offline))->assertOk()->assertSee('lembar kehadiran fisik')->assertDontSee($waiting->name);
        $this->put(route('kegiatan.attendance.update', $offline), ['attendances' => [
            ['registration_id' => $first->id, 'status' => 'present'],
            ['registration_id' => $pending->id, 'status' => 'pending'],
        ]])->assertSessionHasNoErrors();
        $this->get(route('kegiatan.attendance.edit', $online))->assertOk()->assertSee('laporan peserta dari platform meeting');
        $this->put(route('kegiatan.attendance.update', $online), ['attendances' => [
            ['registration_id' => $first->id, 'status' => 'absent'],
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_session_attendances', [
            'activity_session_id' => $offline->id, 'activity_registration_id' => $first->id,
            'status' => 'present', 'recorded_by' => $officer->id, 'recorded_at' => now()->toDateTimeString(),
        ]);
        $this->assertDatabaseHas('activity_session_attendances', [
            'activity_session_id' => $online->id, 'activity_registration_id' => $first->id, 'status' => 'absent',
        ]);
        $this->assertDatabaseMissing('activity_session_attendances', ['activity_registration_id' => $pending->id]);
        $this->assertDatabaseCount('activity_session_attendances', 2);
        $this->travel(1)->hour();
        $this->put(route('kegiatan.attendance.update', $offline), ['attendances' => [['registration_id' => $first->id, 'status' => 'pending']]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_session_attendances', ['activity_session_id' => $offline->id, 'status' => 'pending', 'recorded_at' => now()->toDateTimeString()]);
        $this->assertDatabaseCount('activity_session_attendances', 2);
    }

    public function test_invalid_or_unregistered_targets_roll_back_the_entire_attendance_submission(): void
    {
        $activity = $this->activity();
        $session = $activity->sessions()->first();
        $valid = $this->registration($activity);
        $foreign = $this->registration($this->activity());
        $waiting = $this->registration($activity, attributes: ['status' => 'waitlisted']);
        $cancelled = $this->registration($activity, attributes: ['status' => 'cancelled']);
        $this->actingAs($this->member('bidang_administrasi'));
        foreach ([$foreign, $waiting, $cancelled] as $invalid) {
            $this->put(route('kegiatan.attendance.update', $session), ['attendances' => [
                ['registration_id' => $valid->id, 'status' => 'present'],
                ['registration_id' => $invalid->id, 'status' => 'present'],
            ], 'exception_notes' => 'Tidak boleh tersimpan'])->assertSessionHasErrors('attendance');
            $this->assertDatabaseCount('activity_session_attendances', 0);
            $this->assertNull($session->fresh()->exception_notes);
        }
        $this->putJson(route('kegiatan.attendance.update', $session), ['attendances' => [
            ['registration_id' => $valid->id, 'status' => 'clicked'],
        ]])->assertUnprocessable()->assertJsonValidationErrors('attendances.0.status');
    }

    public function test_exception_notes_do_not_create_participants_and_are_escaped(): void
    {
        $session = $this->activity()->sessions()->first();
        $officer = $this->member('bidang_administrasi');
        $notes = '<script>alert(1)</script> Nama pada lembar tidak terdaftar.';
        $this->actingAs($officer)->put(route('kegiatan.attendance.update', $session), ['exception_notes' => $notes])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('activity_registrations', 0);
        $this->assertDatabaseHas('activity_sessions', ['id' => $session->id, 'exception_notes' => $notes, 'exceptions_recorded_by' => $officer->id]);
        $this->get(route('kegiatan.attendance.edit', $session))->assertOk()->assertSee($notes)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_viewing_online_meeting_link_does_not_mark_attendance(): void
    {
        $activity = $this->activity();
        $session = $activity->sessions()->first();
        $session->update(['mode' => 'online', 'meeting_url' => 'https://example.test/meeting']);
        $this->get(route('kegiatan.show', $activity))->assertOk()->assertDontSee('https://example.test/meeting');
        $member = $this->member();
        $this->registration($activity, $member);
        $this->actingAs($member)->get(route('kegiatan.show', $activity))->assertOk()->assertSee('https://example.test/meeting')->assertSee('Belum diputuskan');
        $this->assertDatabaseCount('activity_session_attendances', 0);
    }

    public function test_draft_and_cancelled_activities_cannot_have_attendance_recorded(): void
    {
        $this->actingAs($this->member('bidang_administrasi'));
        foreach (['draft', 'cancelled'] as $status) {
            $session = $this->activity(['status' => $status])->sessions()->first();
            $this->get(route('kegiatan.attendance.edit', $session))->assertNotFound();
            $this->put(route('kegiatan.attendance.update', $session), ['exception_notes' => 'Test'])->assertSessionHasErrors('attendance');
        }
    }

    public function test_each_registration_has_only_one_record_per_session(): void
    {
        $activity = $this->activity();
        $session = $activity->sessions()->first();
        $registration = $this->registration($activity);
        $data = ['activity_session_id' => $session->id, 'activity_registration_id' => $registration->id, 'status' => 'present'];
        ActivitySessionAttendance::create($data);
        $this->expectException(UniqueConstraintViolationException::class);
        ActivitySessionAttendance::create($data);
    }
}

