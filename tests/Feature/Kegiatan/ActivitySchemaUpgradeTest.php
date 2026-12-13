<?php

namespace Tests\Feature\Kegiatan;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\Department;

class ActivitySchemaUpgradeTest extends KegiatanTestCase
{
    public function test_upgrade_preserves_legacy_participants_attendance_and_activity_evaluation(): void
    {
        $paths = [
            '2026_12_13_000032_create_activity_sessions_table.php',
            '2026_12_13_000033_revise_activity_registrations_table.php',
            '2026_12_13_000034_create_activity_session_attendances_table.php',
            '2026_12_13_000035_revise_activity_evaluations_table.php',
        ];
        $migrations = array_map(fn ($path) => require database_path('migrations/'.$path), $paths);
        foreach (array_reverse($migrations) as $migration) {
            $migration->down();
        }
        $department = Department::create(['name' => 'Dakwah', 'slug' => 'dakwah', 'is_active' => true]);
        $activity = Activity::create([
            'department_id' => $department->id, 'name' => 'Kegiatan lama', 'slug' => 'kegiatan-lama',
            'location' => 'Aula', 'start_datetime' => '2026-12-01 09:00:00', 'quota' => 10, 'status' => 'completed',
        ]);
        $member = $this->member();
        $registrationId = DB::table('activity_registrations')->insertGetId([
            'activity_id' => $activity->id, 'user_id' => $member->id,
            'name' => $member->name, 'npa' => $member->npa, 'asal_pc_code' => 'PC01',
            'registration_source' => 'online', 'status' => 'registered', 'attendance_status' => 'present',
            'registered_at' => now(),
        ]);
        DB::table('activity_evaluations')->insert([
            'activity_id' => $activity->id, 'highlights' => 'Catatan lama', 'organization_evaluation' => 'Evaluasi lama',
            'participant_evaluation' => 'Kolom yang dihapus',
        ]);
        foreach ($migrations as $migration) {
            $migration->up();
        }
        $this->assertDatabaseHas('activity_registrations', ['id' => $registrationId, 'status' => 'registered', 'npa' => $member->npa]);
        $session = $activity->sessions()->sole();
        $this->assertSame('offline', $session->mode);
        $this->assertSame('2026-12-01 09:00:00', $session->start_datetime->toDateTimeString());
        $this->assertDatabaseHas('activity_session_attendances', [
            'activity_session_id' => $session->id, 'activity_registration_id' => $registrationId, 'status' => 'present', 'recorded_by' => null,
        ]);
        $this->assertDatabaseHas('activity_evaluations', ['activity_id' => $activity->id, 'highlights' => 'Catatan lama', 'organization_evaluation' => 'Evaluasi lama']);
        foreach (['attendance_status', 'registration_source', 'cancellation_requested_at', 'confirmed_by'] as $column) {
            $this->assertFalse(Schema::hasColumn('activity_registrations', $column));
        }
        $this->assertFalse(Schema::hasColumn('activity_evaluations', 'participant_evaluation'));
    }
}

