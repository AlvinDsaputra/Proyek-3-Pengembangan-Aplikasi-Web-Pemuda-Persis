<?php

namespace Tests\Feature\Kegiatan;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Modules\Kegiatan\Events\ActivityChanged;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivitySessionAttendance;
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

    public function test_secretary_can_create_a_draft_with_sessions_without_overriding_system_fields(): void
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
                'speaker_name' => 'Ust. Ahmad Fauzan',
                'contact_person' => '0812-0000-1111',
                'quota' => 40,
                'description' => 'Deskripsi kegiatan.',
                'sessions' => [
                    [
                        'name' => 'Sesi pagi',
                        'start_datetime' => '2026-12-20 08:00:00',
                        'end_datetime' => '2026-12-20 10:00:00',
                        'mode' => 'offline',
                        'location' => 'Aula Soreang',
                    ],
                    [
                        'name' => 'Sesi siang',
                        'start_datetime' => '2026-12-20 13:00:00',
                        'end_datetime' => '2026-12-20 15:00:00',
                        'mode' => 'online',
                        'meeting_url' => 'https://example.test/meeting',
                    ],
                ],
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
            'location' => 'Aula Soreang',
            'start_datetime' => '2026-12-20 08:00:00',
            'end_datetime' => '2026-12-20 15:00:00',
        ]);
        $this->assertDatabaseMissing('activities', ['slug' => 'slug-palsu']);

        $activity = Activity::query()->where('slug', 'kajian-kader-cabang')->firstOrFail();
        $this->assertCount(2, $activity->sessions()->get());
        $this->assertDatabaseHas('activity_sessions', [
            'activity_id' => $activity->id,
            'name' => 'Sesi pagi',
            'mode' => 'offline',
            'location' => 'Aula Soreang',
            'meeting_url' => null,
        ]);
        $this->assertDatabaseHas('activity_sessions', [
            'activity_id' => $activity->id,
            'name' => 'Sesi siang',
            'mode' => 'online',
            'location' => null,
            'meeting_url' => 'https://example.test/meeting',
        ]);
    }

    public function test_activity_requires_a_valid_session_schedule(): void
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
                'quota' => 40,
                'sessions' => [
                    [
                        'name' => 'Sesi utama',
                        'start_datetime' => '2026-12-20 12:00:00',
                        'end_datetime' => '2026-12-20 08:00:00',
                        'mode' => 'offline',
                        'location' => 'Aula Soreang',
                    ],
                ],
            ])
            ->assertSessionHasErrors('sessions.0.end_datetime');

        $this->assertDatabaseMissing('activities', [
            'name' => 'Kajian dengan Jadwal Tidak Valid',
        ]);
    }

    public function test_session_end_time_must_be_after_start_time(): void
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
                'name' => 'Kajian dengan Waktu Selesai Sama',
                'quota' => 40,
                'sessions' => [
                    [
                        'name' => 'Sesi utama',
                        'start_datetime' => '2026-12-20 05:00:00',
                        'end_datetime' => '2026-12-20 05:00:00',
                        'mode' => 'offline',
                        'location' => 'Masjid Al-Munawwaroh',
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'sessions.0.end_datetime' => 'Waktu selesai sesi harus setelah waktu mulai.',
            ]);

        $this->assertDatabaseMissing('activities', [
            'name' => 'Kajian dengan Waktu Selesai Sama',
        ]);
    }

    public function test_activity_requires_at_least_one_session(): void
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
                'name' => 'Kajian Tanpa Sesi',
                'quota' => 40,
                'sessions' => [],
            ])
            ->assertSessionHasErrors('sessions');

        $this->assertDatabaseMissing('activities', ['name' => 'Kajian Tanpa Sesi']);
    }

    public function test_session_details_must_match_the_selected_mode(): void
    {
        $secretary = $this->member('sekretaris');
        $department = Department::query()->create([
            'name' => 'Bidang Dakwah',
            'slug' => 'bidang-dakwah',
            'is_active' => true,
        ]);

        $payload = [
            'department_id' => $department->id,
            'name' => 'Kajian Mode Sesi',
            'quota' => 40,
        ];

        $this->actingAs($secretary)
            ->from(route('kegiatan.management.create'))
            ->post(route('kegiatan.management.store'), array_merge($payload, [
                'sessions' => [[
                    'name' => 'Sesi offline',
                    'start_datetime' => '2026-12-20 08:00:00',
                    'mode' => 'offline',
                ]],
            ]))
            ->assertSessionHasErrors('sessions.0.location');

        $this->actingAs($secretary)
            ->from(route('kegiatan.management.create'))
            ->post(route('kegiatan.management.store'), array_merge($payload, [
                'sessions' => [[
                    'name' => 'Sesi online',
                    'start_datetime' => '2026-12-20 08:00:00',
                    'mode' => 'online',
                ]],
            ]))
            ->assertSessionHasErrors('sessions.0.meeting_url');

        $this->assertDatabaseMissing('activities', ['name' => 'Kajian Mode Sesi']);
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
        $session = $activity->sessions()->first();
        $secretary = $this->member('sekretaris');
        Event::fake([ActivityChanged::class]);

        $this->actingAs($secretary)
            ->put(route('kegiatan.management.update', $activity), [
                'department_id' => $activity->department_id,
                'name' => 'Kajian Soreang Diperbarui',
                'quota' => $activity->quota,
                'sessions' => [
                    [
                        'id' => $session->id,
                        'name' => 'Sesi utama diperbarui',
                        'start_datetime' => '2026-12-22 09:00:00',
                        'end_datetime' => '2026-12-22 12:00:00',
                        'mode' => 'offline',
                        'location' => $activity->location,
                    ],
                ],
                'status' => 'draft',
            ])
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'name' => 'Kajian Soreang Diperbarui',
            'status' => 'published',
            'start_datetime' => '2026-12-22 09:00:00',
            'end_datetime' => '2026-12-22 12:00:00',
        ]);
        $this->assertDatabaseHas('activity_sessions', [
            'id' => $session->id,
            'name' => 'Sesi utama diperbarui',
        ]);

        Event::assertDispatched(ActivityChanged::class, function (ActivityChanged $event) use ($activity): bool {
            return $event->activity->is($activity)
                && $event->changeType === 'updated'
                && $event->changes['name']['from'] === 'Kajian Soreang'
                && $event->changes['name']['to'] === 'Kajian Soreang Diperbarui'
                && isset($event->changes['sessions'])
                && $event->changes['sessions']['to'][0]['name'] === 'Sesi utama diperbarui';
        });
    }

    public function test_removing_a_session_with_attendance_is_rejected(): void
    {
        $activity = $this->activity();
        $session = $activity->sessions()->first();
        $registration = $this->registration($activity);
        ActivitySessionAttendance::create([
            'activity_session_id' => $session->id,
            'activity_registration_id' => $registration->id,
            'status' => 'present',
        ]);

        $this->actingAs($this->member('sekretaris'))
            ->from(route('kegiatan.management.edit', $activity))
            ->put(route('kegiatan.management.update', $activity), [
                'department_id' => $activity->department_id,
                'name' => $activity->name,
                'quota' => $activity->quota,
                'sessions' => [
                    [
                        'name' => 'Sesi pengganti',
                        'start_datetime' => '2026-12-22 09:00:00',
                        'mode' => 'offline',
                        'location' => 'Aula Soreang',
                    ],
                ],
            ])
            ->assertSessionHasErrors('sessions');

        $this->assertDatabaseHas('activity_sessions', [
            'id' => $session->id,
            'name' => $session->name,
        ]);
        $this->assertDatabaseHas('activity_session_attendances', [
            'activity_session_id' => $session->id,
            'activity_registration_id' => $registration->id,
        ]);
    }

    public function test_session_from_another_activity_cannot_be_updated(): void
    {
        $activity = $this->activity();
        $foreignSession = $this->activity()->sessions()->first();

        $this->actingAs($this->member('sekretaris'))
            ->from(route('kegiatan.management.edit', $activity))
            ->put(route('kegiatan.management.update', $activity), [
                'department_id' => $activity->department_id,
                'name' => $activity->name,
                'quota' => $activity->quota,
                'sessions' => [
                    [
                        'id' => $foreignSession->id,
                        'name' => 'Sesi asing',
                        'start_datetime' => '2026-12-22 09:00:00',
                        'mode' => 'offline',
                        'location' => 'Aula Soreang',
                    ],
                ],
            ])
            ->assertSessionHasErrors('sessions.0.id');

        $this->assertDatabaseHas('activity_sessions', [
            'id' => $foreignSession->id,
            'name' => $foreignSession->name,
        ]);
    }

    public function test_publishing_a_draft_requires_at_least_one_session(): void
    {
        $activity = $this->activity(['status' => 'draft']);
        $activity->sessions()->delete();

        $this->actingAs($this->member('sekretaris'))
            ->from(route('kegiatan.management.index'))
            ->post(route('kegiatan.management.publish', $activity))
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHasErrors('activity');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'draft',
        ]);
    }

    public function test_published_activity_displays_its_sessions_in_the_public_detail(): void
    {
        $activity = $this->activity();
        $session = $activity->sessions()->first();

        $this->get(route('kegiatan.show', $activity->id))
            ->assertOk()
            ->assertSee($session->name)
            ->assertSee('Offline')
            ->assertSee($activity->location);
    }

    public function test_activity_detail_uses_green_header_without_custom_poster(): void
    {
        $activity = $this->activity();

        $this->get(route('kegiatan.show', $activity->id))
            ->assertOk()
            ->assertDontSee('data-activity-poster', false)
            ->assertSee('from-pine to-pine-deep', false);
    }

    public function test_secretary_can_upload_and_remove_an_activity_poster(): void
    {
        Storage::fake('public');
        $secretary = $this->member('sekretaris');
        $department = Department::query()->create([
            'name' => 'Bidang Kaderisasi',
            'slug' => 'bidang-kaderisasi',
            'is_active' => true,
        ]);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');

        $this->actingAs($secretary)
            ->post(route('kegiatan.management.store'), [
                'department_id' => $department->id,
                'name' => 'Kajian dengan Poster',
                'quota' => 40,
                'sessions' => [[
                    'name' => 'Sesi utama',
                    'start_datetime' => '2026-12-20 08:00:00',
                    'end_datetime' => '2026-12-20 10:00:00',
                    'mode' => 'offline',
                    'location' => 'Aula Soreang',
                ]],
                'poster' => UploadedFile::fake()->createWithContent('poster.png', $png),
            ])
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHasNoErrors();

        $activity = Activity::query()->where('slug', 'kajian-dengan-poster')->firstOrFail();
        $this->assertNotNull($activity->poster_path);
        $this->assertStringStartsWith('kegiatan/poster/', $activity->poster_path);
        Storage::disk('public')->assertExists($activity->poster_path);

        $this->actingAs($secretary)
            ->post(route('kegiatan.management.publish', $activity))
            ->assertRedirect(route('kegiatan.management.index'));

        $this->get(route('kegiatan.show', $activity->id))
            ->assertOk()
            ->assertSee('data-activity-poster', false)
            ->assertSee($activity->posterUrl())
            ->assertSeeInOrder([$activity->name, 'data-activity-poster', 'Belum ada deskripsi tambahan']);

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee('Poster '.$activity->name)
            ->assertSee($activity->posterUrl());

        $previousPosterPath = $activity->poster_path;
        $session = $activity->sessions()->firstOrFail();

        $this->actingAs($secretary)
            ->put(route('kegiatan.management.update', $activity), [
                'department_id' => $activity->department_id,
                'name' => $activity->name,
                'quota' => $activity->quota,
                'remove_poster' => '1',
                'sessions' => [[
                    'id' => $session->id,
                    'name' => $session->name,
                    'start_datetime' => $session->start_datetime->format('Y-m-d H:i:s'),
                    'end_datetime' => $session->end_datetime->format('Y-m-d H:i:s'),
                    'mode' => 'offline',
                    'location' => 'Aula Soreang',
                ]],
            ])
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHasNoErrors();

        $this->assertNull($activity->fresh()->poster_path);
        Storage::disk('public')->assertMissing($previousPosterPath);
        $this->get(route('kegiatan.show', $activity->id))
            ->assertOk()
            ->assertDontSee('data-activity-poster', false)
            ->assertSee('from-pine to-pine-deep', false);
    }

    public function test_secretary_can_close_and_reopen_registration(): void
    {
        $activity = $this->activity(['status' => 'published']);
        $secretary = $this->member('sekretaris');

        $this->actingAs($this->member('anggota'))
            ->post(route('kegiatan.management.close', $activity))
            ->assertForbidden();

        $this->actingAs($secretary)
            ->post(route('kegiatan.management.close', $activity))
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'closed',
        ]);
        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertDontSee($activity->name);
        $this->get(route('kegiatan.show', $activity->id))
            ->assertOk()
            ->assertSee('Status: Ditutup')
            ->assertSee('Pendaftaran ditutup');

        $this->actingAs($secretary)
            ->post(route('kegiatan.management.reopen', $activity))
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'published',
        ]);
        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee($activity->name)
            ->assertSee('Dibuka');
    }

    public function test_closed_registration_cannot_be_reopened_after_first_session_passed(): void
    {
        $activity = $this->activity([
            'status' => 'closed',
            'start_datetime' => '2026-12-01 09:00:00',
        ]);

        $this->actingAs($this->member('sekretaris'))
            ->post(route('kegiatan.management.reopen', $activity))
            ->assertRedirect(route('kegiatan.management.index'))
            ->assertSessionHasErrors('activity');

        $this->assertDatabaseHas('activities', [
            'id' => $activity->id,
            'status' => 'closed',
        ]);
    }

    public function test_closed_activity_after_deadline_shows_disabled_reopen_action(): void
    {
        $this->activity([
            'status' => 'closed',
            'start_datetime' => '2026-12-01 09:00:00',
        ]);

        $this->actingAs($this->member('sekretaris'))
            ->get(route('kegiatan.management.index'))
            ->assertOk()
            ->assertSee('Buka Pendaftaran')
            ->assertSee('Sesi pertama sudah lewat')
            ->assertSee('Pendaftaran sudah lewat');
    }

    public function test_catalog_hides_published_activity_after_registration_deadline(): void
    {
        $activity = $this->activity([
            'status' => 'published',
            'start_datetime' => '2026-12-01 09:00:00',
        ]);

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertDontSee($activity->name)
            ->assertSee('Agenda Dibuka');

        $this->get(route('kegiatan.show', $activity->id))
            ->assertOk()
            ->assertSee('Status: Ditutup')
            ->assertSee('Pendaftaran ditutup');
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
            ->assertSee('Kelola Kegiatan')
            ->assertSee('Tutup Pendaftaran');
        $this->get(route('kegiatan.management.create'))
            ->assertOk()
            ->assertSee('Simpan sebagai Draf')
            ->assertSee('Sesi kegiatan')
            ->assertSee('Tambah Sesi')
            ->assertSee('activitySessionForm(', false);
        $this->get(route('kegiatan.management.edit', $activity))
            ->assertOk()
            ->assertSee('Ubah Kegiatan')
            ->assertSee('Sesi utama');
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
