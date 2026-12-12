<?php

namespace Tests\Feature\Kegiatan;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Modules\Kegiatan\Events\ActivityChanged;
use Modules\Kegiatan\Models\Department;
use PHPUnit\Framework\Attributes\DataProvider;

class ActivityManagementTest extends KegiatanTestCase
{
    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function usersWithoutActivityManagementAccess(): array
    {
        return [
            'anggota' => ['anggota', []],
            'bidang administrasi' => ['bidang_administrasi', []],
            'ketua' => ['ketua', []],
            'superadmin' => ['superadmin', []],
            'sekretaris nonaktif' => ['sekretaris', ['is_active' => false]],
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    #[DataProvider('usersWithoutActivityManagementAccess')]
    public function test_only_active_secretaries_can_manage_activities(string $role, array $attributes): void
    {
        $user = $this->member($role, $attributes);

        $this->assertFalse(Gate::forUser($user)->allows('kegiatan-manage'));

        $this->actingAs($user)
            ->get(route('kegiatan.management.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_before_activity_management(): void
    {
        $this->get(route('kegiatan.management.index'))
            ->assertRedirect(route('login'));
    }

    public function test_secretary_can_create_a_draft_without_overriding_system_fields(): void
    {
        $secretary = $this->member('sekretaris');
        $department = Department::query()->create([
            'name' => 'Bidang Kaderisasi',
            'slug' => 'bidang-kaderisasi',
            'is_active' => true,
        ]);

        $this->actingAs($secretary)
            ->post(route('kegiatan.management.store'), [
                'department_id' => $department->id,
                'name' => 'Kajian Kader Cabang',
                'location' => 'Aula Soreang',
                'start_datetime' => '2026-12-20 08:00:00',
                'end_datetime' => '2026-12-20 12:00:00',
                'quota' => 40,
                'status' => 'published',
                'created_by' => 999,
                'slug' => 'slug-palsu',
            ])
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'department_id' => $department->id,
            'created_by' => $secretary->id,
            'name' => 'Kajian Kader Cabang',
            'slug' => 'kajian-kader-cabang',
            'status' => 'draft',
        ]);
        $this->assertDatabaseMissing('activities', ['slug' => 'slug-palsu']);
    }

    public function test_activity_requires_a_valid_schedule(): void
    {
        $secretary = $this->member('sekretaris');
        $department = Department::query()->create([
            'name' => 'Bidang Dakwah',
            'slug' => 'bidang-dakwah',
            'is_active' => true,
        ]);

        $this->actingAs($secretary)
            ->from(route('kegiatan.management.create'))
            ->post(route('kegiatan.management.store'), [
                'department_id' => $department->id,
                'name' => 'Kajian dengan Jadwal Tidak Valid',
                'location' => 'Aula Soreang',
                'start_datetime' => '2026-12-20 12:00:00',
                'end_datetime' => '2026-12-20 08:00:00',
                'quota' => 40,
            ])
            ->assertSessionHasErrors('end_datetime');

        $this->assertDatabaseMissing('activities', [
            'name' => 'Kajian dengan Jadwal Tidak Valid',
        ]);
    }

    public function test_secretary_can_publish_a_draft_to_the_public_catalog(): void
    {
        $activity = $this->activity(['status' => 'draft']);
        $secretary = $this->member('sekretaris');

        $this->get(route('kegiatan.index'))
            ->assertDontSee($activity->name);

        $this->actingAs($secretary)
            ->post(route('kegiatan.management.publish', $activity))
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'published',
        ]);

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee($activity->name);
    }

    public function test_updating_a_published_activity_dispatches_a_notification_trigger(): void
    {
        $activity = $this->activity(['status' => 'published']);
        $secretary = $this->member('sekretaris');
        Event::fake([ActivityChanged::class]);

        $this->actingAs($secretary)
            ->put(route('kegiatan.management.update', $activity), [
                'department_id' => $activity->department_id,
                'name' => 'Kajian Soreang Diperbarui',
                'location' => $activity->location,
                'start_datetime' => '2026-12-22 09:00:00',
                'end_datetime' => '2026-12-22 12:00:00',
                'quota' => $activity->quota,
                'status' => 'draft',
            ])
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'name' => 'Kajian Soreang Diperbarui',
            'status' => 'published',
        ]);

        Event::assertDispatched(ActivityChanged::class, function (ActivityChanged $event) use ($activity): bool {
            return $event->activity->is($activity)
                && $event->changeType === 'updated'
                && $event->changes['name']['from'] === 'Kajian Soreang'
                && $event->changes['name']['to'] === 'Kajian Soreang Diperbarui';
        });
    }

    public function test_secretary_can_cancel_an_activity_and_dispatch_a_notification_trigger(): void
    {
        $activity = $this->activity(['status' => 'published']);
        $secretary = $this->member('sekretaris');
        Event::fake([ActivityChanged::class]);

        $this->actingAs($secretary)
            ->post(route('kegiatan.management.cancel', $activity), [
                'cancellation_reason' => 'Narasumber berhalangan hadir.',
            ])
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'cancelled',
            'cancellation_reason' => 'Narasumber berhalangan hadir.',
        ]);

        Event::assertDispatched(ActivityChanged::class, function (ActivityChanged $event) use ($activity): bool {
            return $event->activity->is($activity)
                && $event->changeType === 'cancelled'
                && $event->changes['cancellation_reason']['to'] === 'Narasumber berhalangan hadir.';
        });
    }

    public function test_secretary_can_render_activity_management_pages(): void
    {
        $activity = $this->activity(['status' => 'published']);
        $this->actingAs($this->member('sekretaris'));

        $this->get(route('kegiatan.management.index'))
            ->assertOk()
            ->assertSee('Kelola Kegiatan');
        $this->get(route('kegiatan.management.create'))
            ->assertOk()
            ->assertSee('Simpan sebagai Draf');
        $this->get(route('kegiatan.management.edit', $activity))
            ->assertOk()
            ->assertSee('Ubah Kegiatan');
        $this->get(route('kegiatan.management.cancel.form', $activity))
            ->assertOk()
            ->assertSee('Alasan pembatalan');
    }

    public function test_published_activity_guest_action_uses_the_login_return_route(): void
    {
        $activity = $this->activity();

        $this->get(route('kegiatan.show', $activity->id))
            ->assertOk()
            ->assertSee(route('kegiatan.registration.login', $activity), false);
    }

    public function test_only_drafts_can_be_published(): void
    {
        $activity = $this->activity(['status' => 'published']);
        $secretary = $this->member('sekretaris');

        $this->actingAs($secretary)
            ->from(route('kegiatan.management.index'))
            ->post(route('kegiatan.management.publish', $activity))
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHasErrors('activity');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'published',
        ]);
    }

    public function test_cancellation_requires_a_reason_and_leaves_the_activity_unchanged(): void
    {
        $activity = $this->activity(['status' => 'published']);
        $secretary = $this->member('sekretaris');

        $this->actingAs($secretary)
            ->from(route('kegiatan.management.cancel.form', $activity))
            ->post(route('kegiatan.management.cancel', $activity), [])
            ->assertSessionHasErrors('cancellation_reason');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'published',
            'cancellation_reason' => null,
        ]);
    }

    public function test_guest_registration_login_returns_to_the_activity_after_authentication(): void
    {
        $activity = $this->activity();
        $loginRoute = route('kegiatan.registration.login', $activity);

        $this->get($loginRoute)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', $loginRoute);

        $this->actingAs($this->member())
            ->get($loginRoute)
            ->assertRedirect(route('kegiatan.show', $activity->id));
    }
}
