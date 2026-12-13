<?php

namespace Tests\Feature\Kegiatan;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Kegiatan\Models\Activity;
use Modules\Kegiatan\Models\ActivityRegistration;
use Modules\Kegiatan\Models\Department;
use Modules\SharedCore\Models\ProvincialBranch;
use Modules\SharedCore\Models\Role;
use Tests\TestCase;

abstract class KegiatanTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        ProvincialBranch::create(['code' => 'PC01', 'name' => 'PC Soreang']);
        ProvincialBranch::create(['code' => 'PC02', 'name' => 'PC Banjaran']);
        $this->travelTo(now()->setDate(2026, 12, 7)->startOfDay());
    }

    protected function member(string $role = 'anggota', array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'name' => 'Peserta Uji', 'npa' => fake()->unique()->numerify('NPA-########'),
            'asal_pc_code' => 'PC01', 'is_active' => true,
        ], $attributes));
        $user->roles()->attach(Role::where('slug', $role)->firstOrFail(), [
            'assigned_by' => $user->id, 'assigned_at' => now(),
        ]);

        return $user;
    }

    protected function activity(array $attributes = []): Activity
    {
        $department = Department::firstOrCreate(['slug' => 'dakwah'], ['name' => 'Bidang Dakwah', 'is_active' => true]);

        $activity = Activity::create(array_merge([
            'department_id' => $department->id, 'name' => 'Kajian Soreang',
            'slug' => fake()->unique()->uuid(), 'location' => 'Aula Soreang',
            'start_datetime' => now()->addDays(10), 'quota' => 2, 'status' => 'published',
        ], $attributes));

        $activity->sessions()->create([
            'name' => 'Sesi utama', 'mode' => 'offline', 'location' => $activity->location,
            'start_datetime' => $activity->start_datetime, 'end_datetime' => $activity->end_datetime,
        ]);

        return $activity;
    }

    protected function registration(Activity $activity, ?User $user = null, array $attributes = []): ActivityRegistration
    {
        $user ??= $this->member();

        return $activity->registrations()->create(array_merge([
            'user_id' => $user->id, 'name' => $user->name, 'npa' => $user->npa,
            'asal_pc_code' => $user->asal_pc_code, 'status' => 'registered',
            'registered_at' => now(),
        ], $attributes));
    }
}
