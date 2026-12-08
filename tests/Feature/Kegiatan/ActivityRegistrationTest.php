<?php

namespace Tests\Feature\Kegiatan;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\DataProvider;

class ActivityRegistrationTest extends KegiatanTestCase
{
    public function test_one_click_uses_authenticated_profile_and_updates_available_quota(): void
    {
        $activity = $this->activity();
        $member = $this->member();

        $this->actingAs($member)->post(route('kegiatan.registrations.store', $activity), [
            'user_id' => 999, 'npa' => 'FAKE', 'name' => 'Palsu', 'asal_pc_code' => 'PC02', 'attendance_status' => 'present',
        ])->assertRedirect(route('kegiatan.show', $activity->id))->assertSessionHas('success');

        $this->assertDatabaseHas('activity_registrations', [
            'activity_id' => $activity->id, 'user_id' => $member->id,
            'name' => $member->name, 'npa' => $member->npa, 'asal_pc_code' => 'PC01',
            'status' => 'registered', 'attendance_status' => 'pending', 'registration_source' => 'online',
        ]);
        $this->assertSame(2, $activity->fresh()->quota);
        $this->assertSame(1, $activity->fresh()->remainingQuota());
        $this->get(route('kegiatan.show', $activity->id))->assertOk()->assertSee('Status pendaftaran: Terdaftar')->assertDontSee('action="'.route('kegiatan.registrations.store', $activity).'"', false);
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
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))
            ->assertSessionHasErrors(['registration' => 'Pendaftaran kegiatan ini tidak dibuka.']);
        $this->assertDatabaseCount('activity_registrations', 0);
        if ($status !== 'draft') {
            $this->get(route('kegiatan.show', $activity->id))->assertOk()->assertSee('Pendaftaran tidak dibuka');
        }
    }

    public function test_final_slot_is_not_available_to_a_second_participant(): void
    {
        $activity = $this->activity(['quota' => 1]);
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))->assertSessionHasNoErrors();
        $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))
            ->assertSessionHasErrors(['registration' => 'Kuota kegiatan sudah penuh.']);
        $this->assertDatabaseCount('activity_registrations', 1);
        $this->get(route('kegiatan.show', $activity->id))->assertOk()->assertSee('Kuota penuh');
    }

    public function test_zero_quota_means_unlimited_as_in_existing_catalog(): void
    {
        $activity = $this->activity(['quota' => 0]);
        foreach (range(1, 3) as $number) {
            $this->actingAs($this->member())->post(route('kegiatan.registrations.store', $activity))->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('activity_registrations', 3);
        $this->assertNull($activity->remainingQuota());
    }

    public function test_only_confirmed_cancellations_release_capacity(): void
    {
        $activity = $this->activity(['quota' => 1]);
        $registration = $this->registration($activity, attributes: ['cancellation_requested_at' => now(), 'cancellation_reason' => 'Berhalangan']);
        $member = $this->member();
        $this->actingAs($member)->post(route('kegiatan.registrations.store', $activity))->assertSessionHasErrors('registration');
        $registration->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->post(route('kegiatan.registrations.store', $activity))->assertRedirect(route('kegiatan.show', $activity->id));
        $this->assertSame(1, $activity->activeRegistrations()->count());
        $this->assertDatabaseCount('activity_registrations', 2);
    }

    public function test_cancelled_registration_is_not_silently_reactivated(): void
    {
        $activity = $this->activity();
        $member = $this->member();
        $this->registration($activity, $member, ['status' => 'cancelled', 'cancellation_reason' => 'Batal']);
        $this->actingAs($member)->post(route('kegiatan.registrations.store', $activity))->assertSessionHasErrors('registration');
        $this->assertDatabaseHas('activity_registrations', ['user_id' => $member->id, 'status' => 'cancelled']);
    }

    public function test_guests_officers_and_inactive_members_cannot_register(): void
    {
        $activity = $this->activity();
        $url = route('kegiatan.registrations.store', $activity);
        $this->post($url)->assertRedirect(route('login'));
        foreach (['sekretaris', 'ketua', 'bidang_administrasi', 'superadmin'] as $role) {
            $this->actingAs($this->member($role))->post($url)->assertForbidden();
        }
        $this->actingAs($this->member(attributes: ['is_active' => false]))->post($url)->assertForbidden();
        $this->actingAs(User::factory()->create())->post($url)->assertForbidden();
        $this->assertDatabaseCount('activity_registrations', 0);
    }

    public function test_incomplete_profile_is_rejected_without_accepting_posted_identity(): void
    {
        $activity = $this->activity();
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
