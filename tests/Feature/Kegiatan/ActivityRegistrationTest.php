<?php

namespace Tests\Feature\Kegiatan;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Event;
use Modules\Kegiatan\Events\ActivityRegistrationPromoted;
use Modules\Kegiatan\Services\ActivityRegistrationService;
use PHPUnit\Framework\Attributes\DataProvider;

class ActivityRegistrationTest extends KegiatanTestCase
{
    public function test_one_click_uses_authenticated_profile_and_leaves_session_attendance_pending(): void
    {
        $activity = $this->activity();
        $member = $this->member();
        $this->actingAs($member)->post(route('kegiatan.registrations.store', $activity), [
            'user_id' => 999, 'npa' => 'FAKE', 'name' => 'Palsu', 'asal_pc_code' => 'PC02', 'attendance_status' => 'present',
        ])->assertRedirect(route('kegiatan.show', $activity->id))->assertSessionHas('success');
        $this->assertDatabaseHas('activity_registrations', [
            'activity_id' => $activity->id, 'user_id' => $member->id,
            'name' => $member->name, 'npa' => $member->npa, 'asal_pc_code' => 'PC01', 'status' => 'registered',
        ]);
        $this->assertDatabaseCount('activity_session_attendances', 0);
        $this->assertSame(1, $activity->fresh()->remainingQuota());
        $this->get(route('kegiatan.show', $activity->id))->assertOk()->assertSee('Status pendaftaran: Terdaftar')
            ->assertSee('Belum diputuskan')->assertDontSee('action="'.route('kegiatan.registrations.store', $activity).'"', false);
        $this->get(route('kegiatan.index'))->assertOk()->assertSee('1 Peserta');
    }

    public function test_repeated_click_does_not_create_duplicate_registration(): void
    {
        $activity = $this->activity();
        $this->actingAs($this->member());
        $this->post(route('kegiatan.registrations.store', $activity))->assertSessionHasNoErrors();
        $this->post(route('kegiatan.registrations.store', $activity))->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('activity_registrations', 1);
    }

    public static function closedStatuses(): array
    {
        return [['draft'], ['closed'], ['completed'], ['cancelled']];
    }

    #[DataProvider('closedStatuses')]
    public function test_registration_rejects_every_status_other_than_published(string $status): void
    {
        $activity = $this->activity(['status' => $status]);
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('activity_registrations', 0);
    }

    public function test_final_slot_is_not_available_to_a_second_participant_who_joins_waitlist(): void
    {
        $activity = $this->activity(['quota' => 1]);
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))->assertSessionHasNoErrors();
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))->assertSessionHasNoErrors();
        $this->assertSame(1, $activity->activeRegistrations()->count());
        $this->assertSame(1, $activity->registrations()->where('status', 'waitlisted')->count());
        $this->get(route('kegiatan.show', $activity->id))->assertOk()->assertSee('Status pendaftaran: Daftar tunggu');
        $this->actingAs($this->member())->get(route('kegiatan.show', $activity->id))->assertSee('Masuk Daftar Tunggu (1-Klik)');
    }

    public function test_zero_quota_means_every_participant_is_waitlisted(): void
    {
        $activity = $this->activity(['quota' => 0]);
        foreach (range(1, 3) as $number) {
            $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))->assertSessionHasNoErrors();
        }
        $this->assertSame(3, $activity->registrations()->where('status', 'waitlisted')->count());
        $this->assertSame(0, $activity->remainingQuota());
        $this->assertSame(0, $activity->activeRegistrations()->count());
    }

    public function test_cancellation_immediately_promotes_oldest_waiting_participant_and_dispatches_trigger_once(): void
    {
        Event::fake([ActivityRegistrationPromoted::class]);
        $activity = $this->activity(['quota' => 1]);
        $service = app(ActivityRegistrationService::class);
        $first = $this->member();
        $service->register($activity, $first);
        $oldest = $service->register($activity, $this->member());
        $newest = $service->register($activity, $this->member());
        $this->actingAs($first)->post(route('kegiatan.registrations.cancel', $activity), ['cancellation_reason' => 'Berhalangan'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('activity_registrations', ['user_id' => $first->id, 'status' => 'cancelled', 'cancellation_reason' => 'Berhalangan']);
        $this->assertSame('registered', $oldest->fresh()->status);
        $this->assertSame('waitlisted', $newest->fresh()->status);
        Event::assertDispatched(ActivityRegistrationPromoted::class, fn ($event) => $event->registration->id === $oldest->id);
        $this->post(route('kegiatan.registrations.cancel', $activity), ['cancellation_reason' => 'Ulang'])->assertSessionHasErrors('registration');
        Event::assertDispatchedTimes(ActivityRegistrationPromoted::class, 1);
    }

    public function test_cancel_and_reregister_reuses_row_but_rejoins_tail_even_with_same_timestamp(): void
    {
        Event::fake([ActivityRegistrationPromoted::class]);
        $activity = $this->activity(['quota' => 1]);
        $service = app(ActivityRegistrationService::class);
        $registeredUser = $this->member();
        $service->register($activity, $registeredUser);
        $waitingUser = $this->member();
        $original = $service->register($activity, $waitingUser);
        $next = $service->register($activity, $this->member());
        $service->cancel($activity, $waitingUser, 'Batal sementara');
        Event::assertNotDispatched(ActivityRegistrationPromoted::class);
        $rejoined = $service->register($activity, $waitingUser);
        $this->assertSame($original->id, $rejoined->id);
        $this->assertNull($rejoined->cancelled_at);
        $this->assertNull($rejoined->cancellation_reason);
        $this->assertGreaterThan($next->waitlist_sequence, $rejoined->waitlist_sequence);
        $service->cancel($activity, $registeredUser, 'Berhalangan');
        $this->assertSame('registered', $next->fresh()->status);
        $this->assertSame('waitlisted', $rejoined->fresh()->status);
        $this->assertDatabaseCount('activity_registrations', 3);
    }

    public static function deadlineTimes(): array
    {
        return [
            ['2026-12-16 23:59:59', true],
            ['2026-12-17 00:00:00', false],
            ['2026-12-17 08:59:59', false],
            ['2026-12-18 09:00:00', false],
        ];
    }

    #[DataProvider('deadlineTimes')]
    public function test_registration_and_cancellation_cutoff_uses_date_of_first_session_in_wib(string $time, bool $allowed): void
    {
        $activity = $this->activity(['start_datetime' => '2026-12-20 09:00:00', 'quota' => 3]);
        $activity->sessions()->create(['name' => 'Sesi lebih awal', 'start_datetime' => '2026-12-17 09:00:00', 'mode' => 'online']);
        $existing = $this->member();
        $this->registration($activity, $existing);
        $this->travelTo(CarbonImmutable::parse($time, 'Asia/Jakarta'));
        $response = $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity));
        $cancel = $this->actingAs($existing)->post(route('kegiatan.registrations.cancel', $activity), ['cancellation_reason' => 'Berhalangan']);
        if ($allowed) {
            $response->assertSessionHasNoErrors();
            $cancel->assertSessionHasNoErrors();
            $this->assertDatabaseHas('activity_registrations', ['user_id' => $existing->id, 'status' => 'cancelled']);
        } else {
            $response->assertSessionHasErrors('registration');
            $cancel->assertSessionHasErrors('registration');
            $this->assertDatabaseCount('activity_registrations', 1);
            $this->assertDatabaseHas('activity_registrations', ['user_id' => $existing->id, 'status' => 'registered']);
        }
    }

    public function test_activities_without_sessions_cannot_accept_registration(): void
    {
        $activity = $this->activity();
        $activity->sessions()->delete();
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))->assertSessionHasErrors('registration');
    }

    public function test_participant_cannot_cancel_someone_elses_registration_and_reason_is_required(): void
    {
        $activity = $this->activity();
        $owner = $this->member();
        $registration = $this->registration($activity, $owner);
        $this->actingAs($this->member())->post(route('kegiatan.registrations.cancel', $activity), [
            'user_id' => $owner->id, 'registration_id' => $registration->id, 'cancellation_reason' => 'Palsu',
        ])->assertSessionHasErrors('registration');
        $this->actingAs($owner)->post(route('kegiatan.registrations.cancel', $activity))->assertSessionHasErrors('cancellation_reason');
        $this->assertSame('registered', $registration->fresh()->status);
    }

    public function test_guests_officers_and_inactive_members_cannot_register_or_cancel(): void
    {
        $activity = $this->activity();
        foreach (['kegiatan.registrations.store', 'kegiatan.registrations.cancel'] as $route) {
            $this->post(route($route, $activity))->assertRedirect(route('login'));
        }
        foreach (['sekretaris', 'ketua', 'bidang_administrasi', 'superadmin'] as $role) {
            $this->actingAs($this->member($role));
            $this->post(route('kegiatan.registrations.store', $activity))->assertForbidden();
            $this->post(route('kegiatan.registrations.cancel', $activity))->assertForbidden();
        }
        $this->actingAs($this->member(attributes: ['is_active' => false]))->post(route('kegiatan.registrations.store', $activity))->assertForbidden();
        $this->actingAs(User::factory()->create())->post(route('kegiatan.registrations.store', $activity))->assertForbidden();
        $this->assertDatabaseCount('activity_registrations', 0);
    }

    public function test_on_site_registration_and_incomplete_profiles_are_rejected(): void
    {
        $activity = $this->activity();
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity), ['registration_source' => 'on_site'])
            ->assertSessionHasErrors('registration_source');
        $this->actingAs($this->member(attributes: ['npa' => null, 'asal_pc_code' => null]))
            ->post(route('kegiatan.registrations.store', $activity), ['npa' => 'FORGED', 'asal_pc_code' => 'PC01'])
            ->assertSessionHasErrors('registration');
        $this->assertDatabaseCount('activity_registrations', 0);
    }

    public function test_database_enforces_one_registration_per_user_and_activity(): void
    {
        $activity = $this->activity();
        $member = $this->member();
        $this->registration($activity, $member);
        $this->expectException(UniqueConstraintViolationException::class);
        $this->registration($activity, $member);
    }
}
